<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BookingController.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/views/book_ticket.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Invalid security token. Please refresh and try again.');
    header('Location: ' . BASE_URL . '/views/book_ticket.php');
    exit;
}

$scheduleId     = (int)($_POST['schedule_id'] ?? 0);
$rawSeats       = $_POST['selected_seats'] ?? '';
$passengerName  = trim((string)($_POST['passenger_name'] ?? ''));
$passengerPhone = trim((string)($_POST['passenger_phone'] ?? ''));
$passengerEmail = trim((string)($_POST['passenger_email'] ?? ''));

if ($scheduleId <= 0) {
    set_flash('error', 'Please select a valid departure schedule.');
    header('Location: ' . BASE_URL . '/views/book_ticket.php');
    exit;
}

if (!is_string($rawSeats) || trim($rawSeats) === '') {
    set_flash('error', 'Please select at least one available seat on the bus map.');
    header('Location: ' . BASE_URL . '/views/book_ticket.php?schedule_id=' . $scheduleId);
    exit;
}

// Strict validation: reject the entire request if any token is non-numeric, out of bounds, or duplicated
$tokens = explode(',', trim($rawSeats));
$seatNumbers = [];
foreach ($tokens as $tok) {
    $clean = trim($tok);
    if ($clean === '' || !ctype_digit($clean)) {
        set_flash('error', 'Invalid seat selection payload. Please reselect your seats.');
        header('Location: ' . BASE_URL . '/views/book_ticket.php?schedule_id=' . $scheduleId);
        exit;
    }
    $num = (int)$clean;
    if ($num < 1 || $num > 33) {
        set_flash('error', "Seat #{$num} is outside the valid 1–33 bus seat range.");
        header('Location: ' . BASE_URL . '/views/book_ticket.php?schedule_id=' . $scheduleId);
        exit;
    }
    if (in_array($num, $seatNumbers, true)) {
        set_flash('error', "Duplicate seat #{$num} submitted. Please reselect your seats.");
        header('Location: ' . BASE_URL . '/views/book_ticket.php?schedule_id=' . $scheduleId);
        exit;
    }
    $seatNumbers[] = $num;
}

if (count($seatNumbers) < 1 || count($seatNumbers) > 6) {
    set_flash('error', 'You may reserve between 1 and 6 seats per booking.');
    header('Location: ' . BASE_URL . '/views/book_ticket.php?schedule_id=' . $scheduleId);
    exit;
}

if ($passengerName === '' || strlen($passengerPhone) < 7 || !filter_var($passengerEmail, FILTER_VALIDATE_EMAIL)) {
    set_flash('error', 'Please enter valid passenger contact details (full name, phone number, and email).');
    header('Location: ' . BASE_URL . '/views/book_ticket.php?schedule_id=' . $scheduleId);
    exit;
}

$result = create_seat_hold_ctr(
    (int)$_SESSION['user_id'],
    $scheduleId,
    $seatNumbers,
    $passengerName,
    $passengerPhone,
    $passengerEmail
);

if (!$result['success']) {
    set_flash('error', $result['error']);
    header('Location: ' . BASE_URL . '/views/book_ticket.php?schedule_id=' . $scheduleId);
    exit;
}

set_flash('success', 'Seats temporarily held! Complete payment before the hold timer expires.');
header('Location: ' . BASE_URL . '/views/booking_summary.php?booking_id=' . (int)$result['booking_id']);
exit;
?>