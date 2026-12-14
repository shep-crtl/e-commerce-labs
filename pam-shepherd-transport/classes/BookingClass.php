<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of row-level locking order to prevent seat double-booking.
 * - Suggestions for expired hold cleanup query optimization.
 *
 * Independently developed:
 * - Seat reservation lifecycle, fare calculation, and hold expiration logic.
 * - Booking reference generation and customer booking retrieval queries.
 */

require_once __DIR__ . '/../core/db_class.php';

class BookingClass extends Database
{
    /**
     * Releases expired temporary holds so locked seats return to 'available'.
     */
    public function releaseExpiredHolds(): int
    {
        $this->conn->begin_transaction();
        try {
            $updateSeats = $this->conn->prepare(
                "UPDATE pst_booking_seats bs
                 INNER JOIN pst_bookings b ON bs.booking_id = b.booking_id
                 SET bs.seat_status = 'expired',
                     bs.active_seat_lock = NULL
                 WHERE b.status = 'pending_payment'
                   AND b.hold_expires_at <= NOW()
                   AND bs.seat_status = 'held'"
            );
            $updateSeats->execute();
            $releasedCount = $updateSeats->affected_rows;
            $updateSeats->close();

            $updateBookings = $this->conn->prepare(
                "UPDATE pst_bookings
                 SET status = 'expired'
                 WHERE status = 'pending_payment'
                   AND hold_expires_at <= NOW()"
            );
            $updateBookings->execute();
            $updateBookings->close();

            $this->conn->commit();
            return $releasedCount;
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('releaseExpiredHolds error: ' . $e->getMessage());
            return 0;
        }
    }

    public function getHoldMinutes(): int
    {
        $res = $this->conn->query("SELECT setting_value FROM pst_system_settings WHERE setting_key = 'seat_hold_minutes' LIMIT 1");
        if ($res && ($row = $res->fetch_assoc())) {
            $mins = (int)$row['setting_value'];
            return ($mins > 0 && $mins <= 60) ? $mins : 10;
        }
        return 10;
    }

    public function getTotalBusSeats(): int
    {
        $res = $this->conn->query("SELECT setting_value FROM pst_system_settings WHERE setting_key = 'bus_total_seats' LIMIT 1");
        if ($res && ($row = $res->fetch_assoc())) {
            $total = (int)$row['setting_value'];
            return ($total > 0 && $total <= 100) ? $total : 33;
        }
        return 33;
    }

    /**
     * Atomically locks validated seat numbers using MySQL NOW() + hold_minutes
     * and database-level UNIQUE KEY uq_active_schedule_seat protection.
     */
    public function createSeatHold(
        int $customerId,
        int $scheduleId,
        array $seatNumbers,
        string $passengerName,
        string $passengerPhone,
        string $passengerEmail
    ): array {
        $this->releaseExpiredHolds();

        $maxSeats = $this->getTotalBusSeats();

        // Reject if empty, exceeds 6 seats per order, or contains duplicate entries
        if (empty($seatNumbers) || count($seatNumbers) > 6) {
            return ['success' => false, 'error' => 'Please select between 1 and 6 seats per booking.'];
        }
        if (count($seatNumbers) !== count(array_unique($seatNumbers))) {
            return ['success' => false, 'error' => 'Duplicate seat numbers detected in request.'];
        }

        foreach ($seatNumbers as $sn) {
            if (!is_int($sn) || $sn < 1 || $sn > $maxSeats) {
                return ['success' => false, 'error' => "Seat #{$sn} is outside the valid 1–{$maxSeats} range."];
            }
        }

        sort($seatNumbers);
        $holdMinutes = $this->getHoldMinutes();

        $this->conn->begin_transaction();
        try {
            // 1. Lock schedule row and verify it is open
            $schStmt = $this->conn->prepare(
                "SELECT s.schedule_id, s.route_id, s.status FROM pst_schedules s INNER JOIN pst_routes r ON s.route_id = r.route_id WHERE s.schedule_id = ? AND s.status = 'scheduled' AND s.departure_datetime > NOW() AND r.is_active = 1 FOR UPDATE"
            );
            $schStmt->bind_param('i', $scheduleId);
            $schStmt->execute();
            $schedule = $schStmt->get_result()->fetch_assoc();
            $schStmt->close();

            if (!$schedule || $schedule['status'] !== 'scheduled') {
                $this->conn->rollback();
                return ['success' => false, 'error' => 'The selected departure schedule is no longer available.'];
            }

            $routeId = (int)$schedule['route_id'];

            // 2. Lock and verify every requested seat against bus_seat_config & active booking_seats
            $seatDetails = [];
            $totalAmount = 0.00;

            $seatCheckStmt = $this->conn->prepare(
                "SELECT bsc.seat_number, tc.class_id, tc.class_name,
                        COALESCE(rcp.fare_amount, 0.00) AS seat_price,
                        bs.booking_seat_id
                 FROM pst_bus_seat_config bsc
                 INNER JOIN pst_ticket_classes tc ON bsc.class_id = tc.class_id
                 LEFT JOIN pst_route_class_prices rcp ON rcp.route_id = ? AND rcp.class_id = tc.class_id
                 LEFT JOIN pst_booking_seats bs
                        ON bs.schedule_id = ?
                       AND bs.seat_number = bsc.seat_number
                       AND bs.active_seat_lock = 1
                 WHERE bsc.seat_number = ? AND tc.is_active = 1 AND rcp.fare_amount > 0
                 FOR UPDATE"
            );

            foreach ($seatNumbers as $seatNum) {
                $seatCheckStmt->bind_param('iii', $routeId, $scheduleId, $seatNum);
                $seatCheckStmt->execute();
                $info = $seatCheckStmt->get_result()->fetch_assoc();

                if (!$info) {
                    $seatCheckStmt->close();
                    $this->conn->rollback();
                    return ['success' => false, 'error' => "Seat #{$seatNum} is not configured on this bus."];
                }

                if (!empty($info['booking_seat_id'])) {
                    $seatCheckStmt->close();
                    $this->conn->rollback();
                    return ['success' => false, 'error' => "Seat #{$seatNum} was just reserved by another passenger. Please select another seat."];
                }

                if ((float)$info['seat_price'] <= 0) {
                    $seatCheckStmt->close();
                    $this->conn->rollback();
                    return ['success' => false, 'error' => "Fare pricing is not configured for Seat #{$seatNum}."];
                }

                $seatDetails[] = $info;
                $totalAmount += (float)$info['seat_price'];
            }
            $seatCheckStmt->close();

            // 3. Insert booking header using database NOW() + hold_minutes for consistent expiration
            $bookingRef = 'PST-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $bookStmt = $this->conn->prepare(
                "INSERT INTO pst_bookings
                 (booking_ref, customer_id, schedule_id, passenger_name, passenger_phone, passenger_email, total_amount, status, hold_expires_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'pending_payment', DATE_ADD(NOW(), INTERVAL ? MINUTE))"
            );
            $bookStmt->bind_param(
                'siisssdi',
                $bookingRef,
                $customerId,
                $scheduleId,
                $passengerName,
                $passengerPhone,
                $passengerEmail,
                $totalAmount,
                $holdMinutes
            );
            if (!$bookStmt->execute()) {
                $bookStmt->close();
                $this->conn->rollback();
                return ['success' => false, 'error' => 'Could not initialize booking record.'];
            }
            $bookingId = (int)$this->conn->insert_id;
            $bookStmt->close();

            // 4. Insert seat locks protected by uq_active_schedule_seat (schedule_id, seat_number, active_seat_lock)
            $lockVal = 1;
            $insertSeatStmt = $this->conn->prepare(
                "INSERT INTO pst_booking_seats
                 (booking_id, schedule_id, seat_number, class_id, seat_price, active_seat_lock, seat_status)
                 VALUES (?, ?, ?, ?, ?, ?, 'held')"
            );

            foreach ($seatDetails as $sd) {
                $sn = (int)$sd['seat_number'];
                $cid = (int)$sd['class_id'];
                $price = (float)$sd['seat_price'];
                $insertSeatStmt->bind_param('iiiidi', $bookingId, $scheduleId, $sn, $cid, $price, $lockVal);
                if (!$insertSeatStmt->execute()) {
                    $insertSeatStmt->close();
                    $this->conn->rollback();
                    return ['success' => false, 'error' => "Seat #{$sn} is no longer available. Please choose another seat."];
                }
            }
            $insertSeatStmt->close();

            $this->conn->commit();
            return [
                'success'     => true,
                'booking_id'  => $bookingId,
                'booking_ref' => $bookingRef
            ];
        } catch (Throwable $e) {
            $this->conn->rollback();
            error_log('createSeatHold exception: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Seat availability changed while processing your request. Please choose another seat.'];
        }
    }

    /**
     * Fetches a booking strictly owned by $customerId, along with server-synchronized UNIX timestamps.
     */
    public function getBookingDetails(int $bookingId, int $customerId): ?array
    {
        $this->releaseExpiredHolds();

        $stmt = $this->conn->prepare(
            "SELECT b.*,
                    UNIX_TIMESTAMP(b.hold_expires_at) AS expires_unix,
                    UNIX_TIMESTAMP(NOW()) AS server_now_unix,
                    s.departure_datetime, s.estimated_arrival_datetime, s.is_demo,
                    r.origin, r.destination, r.estimated_duration
             FROM pst_bookings b
             INNER JOIN pst_schedules s ON b.schedule_id = s.schedule_id
             INNER JOIN pst_routes r ON s.route_id = r.route_id
             WHERE b.booking_id = ? AND b.customer_id = ?
             LIMIT 1"
        );
        if (!$stmt) return null;
        $stmt->bind_param('ii', $bookingId, $customerId);
        $stmt->execute();
        $booking = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$booking) {
            return null;
        }

        $seatStmt = $this->conn->prepare(
            "SELECT bs.seat_number, bs.seat_price, bs.seat_status, bsc.seat_position, tc.class_name, tc.badge_color
             FROM pst_booking_seats bs
             INNER JOIN pst_ticket_classes tc ON bs.class_id = tc.class_id
             INNER JOIN pst_bus_seat_config bsc ON bs.seat_number = bsc.seat_number
             WHERE bs.booking_id = ?
             ORDER BY bs.seat_number ASC"
        );
        $seatStmt->bind_param('i', $bookingId);
        $seatStmt->execute();
        $booking['seats'] = $seatStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $seatStmt->close();

        return $booking;
    }
}
?>