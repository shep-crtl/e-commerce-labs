<?php
require_once __DIR__ . '/../classes/BookingClass.php';

function create_seat_hold_ctr(
    int $customerId,
    int $scheduleId,
    array $seatNumbers,
    string $passengerName,
    string $passengerPhone,
    string $passengerEmail
): array {
    $b = new BookingClass();
    return $b->createSeatHold($customerId, $scheduleId, $seatNumbers, $passengerName, $passengerPhone, $passengerEmail);
}

function get_customer_booking_ctr(int $bookingId, int $customerId): ?array {
    $b = new BookingClass();
    return $b->getBookingDetails($bookingId, $customerId);
}
?>