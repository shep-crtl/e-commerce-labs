<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of SQL join conditions for route and fare lookups.
 *
 * Independently developed:
 * - Schedule, route, fare, and seat-map availability data retrieval.
 * - Public-safe seat state mapping for the booking frontend.
 */

require_once __DIR__ . '/../core/db_class.php';

class TransportClass extends Database
{
    public function getActiveRoutes(): array
    {
        $sql = "SELECT route_id, origin, destination, distance_km, estimated_duration
                FROM pst_routes
                WHERE is_active = 1
                ORDER BY route_id ASC";
        $res = $this->conn->query($sql);
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getUpcomingSchedules(?int $routeId = null, ?string $travelDate = null): array
    {
        $where = ["s.status = 'scheduled'", "r.is_active = 1", "s.departure_datetime > NOW()"];
        $types = '';
        $params = [];

        if ($routeId !== null && $routeId > 0) {
            $where[] = "s.route_id = ?";
            $types .= 'i';
            $params[] = $routeId;
        }

        if ($travelDate !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $travelDate)) {
            $where[] = "DATE(s.departure_datetime) = ?";
            $types .= 's';
            $params[] = $travelDate;
        }

        $sql = "SELECT s.schedule_id, s.route_id, s.departure_datetime, s.estimated_arrival_datetime, s.status, s.is_demo,
                       r.origin, r.destination, r.distance_km, r.estimated_duration,
                       (33 - COALESCE(taken.taken_cnt, 0)) AS available_seats,
                       min_fare.min_fare
                FROM pst_schedules s
                INNER JOIN pst_routes r ON s.route_id = r.route_id
                LEFT JOIN (
                    SELECT schedule_id, COUNT(*) AS taken_cnt
                    FROM pst_booking_seats
                    WHERE active_seat_lock = 1
                    GROUP BY schedule_id
                ) taken ON taken.schedule_id = s.schedule_id
                LEFT JOIN (
                    SELECT route_id, MIN(fare_amount) AS min_fare
                    FROM pst_route_class_prices
                    WHERE fare_amount > 0
                    GROUP BY route_id
                ) min_fare ON min_fare.route_id = s.route_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY s.departure_datetime ASC";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) return [];
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getScheduleById(int $scheduleId): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT s.schedule_id, s.route_id, s.departure_datetime, s.estimated_arrival_datetime, s.status, s.is_demo,
                    r.origin, r.destination, r.distance_km, r.estimated_duration
             FROM pst_schedules s
             INNER JOIN pst_routes r ON s.route_id = r.route_id
             WHERE s.schedule_id = ? AND r.is_active = 1 AND s.status = 'scheduled' AND s.departure_datetime > NOW()
             LIMIT 1"
        );
        if (!$stmt) return null;
        $stmt->bind_param('i', $scheduleId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function getRouteClassPrices(int $routeId): array
    {
        $stmt = $this->conn->prepare(
            "SELECT tc.class_id, tc.class_name, tc.description, tc.badge_color,
                    rcp.fare_amount, rcp.is_demo
             FROM pst_ticket_classes tc
             INNER JOIN pst_route_class_prices rcp ON tc.class_id = rcp.class_id
             WHERE rcp.route_id = ? AND tc.is_active = 1 AND rcp.fare_amount > 0
             ORDER BY tc.class_id ASC"
        );
        if (!$stmt) return [];
        $stmt->bind_param('i', $routeId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /**
     * Returns public-safe 33-seat availability & class configuration for a schedule.
     * Exposes only availability ('available' | 'held' | 'booked' | 'unavailable')—no customer IDs or hold timestamps.
     */
    public function getSeatMapForSchedule(int $scheduleId): array
    {
        $schedule = $this->getScheduleById($scheduleId);
        if (!$schedule) {
            return [];
        }

        $routeId = (int)$schedule['route_id'];
        $stmt = $this->conn->prepare(
            "SELECT bsc.seat_number, bsc.seat_position,
                    tc.class_id, tc.class_name, tc.badge_color, tc.description, tc.is_active AS class_is_active,
                    COALESCE(rcp.fare_amount, 0.00) AS seat_price,
                    COALESCE(rcp.is_demo, 1) AS is_demo,
                    bs.seat_status
             FROM pst_bus_seat_config bsc
             INNER JOIN pst_ticket_classes tc ON bsc.class_id = tc.class_id
             LEFT JOIN pst_route_class_prices rcp ON rcp.route_id = ? AND rcp.class_id = tc.class_id
             LEFT JOIN pst_booking_seats bs
                    ON bs.schedule_id = ?
                   AND bs.seat_number = bsc.seat_number
                   AND bs.active_seat_lock = 1
             ORDER BY bsc.seat_number ASC"
        );
        if (!$stmt) return [];
        $stmt->bind_param('ii', $routeId, $scheduleId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $sanitized = [];
        foreach ($rows as $r) {
            $status = 'available';
            if ($r['seat_status'] === 'confirmed') {
                $status = 'booked';
            } elseif ($r['seat_status'] === 'held') {
                $status = 'held';
            } elseif ((int)$r['class_is_active'] !== 1 || (float)$r['seat_price'] <= 0) {
                $status = 'unavailable';
            }

            $sanitized[] = [
                'seat_number'   => (int)$r['seat_number'],
                'seat_position' => $r['seat_position'],
                'class_id'      => (int)$r['class_id'],
                'class_name'    => $r['class_name'],
                'badge_color'   => $r['badge_color'],
                'description'   => $r['description'],
                'seat_price'    => number_format((float)$r['seat_price'], 2, '.', ''),
                'is_demo'       => (int)$r['is_demo'],
                'availability'  => $status
            ];
        }

        return $sanitized;
    }
}
?>