<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of output escaping across schedule and fare dropdowns.
 * - Minor HTML markup for the seat availability status legend.
 *
 * Independently developed:
 * - Ticket booking page layout, route/departure filters, and seat-map container.
 * - Passenger details form, CSRF integration, and booking script wiring.
 */

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/TransportController.php';

$routes = get_active_routes_ctr();
$selectedRouteId = isset($_GET['route_id']) ? (int)$_GET['route_id'] : 0;
$selectedDate = (isset($_GET['date']) && is_string($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $_GET['date'])) ? $_GET['date'] : '';
$schedules = get_upcoming_schedules_ctr($selectedRouteId > 0 ? $selectedRouteId : null, $selectedDate !== '' ? $selectedDate : null);

$requestedScheduleId = isset($_GET['schedule_id']) ? (int)$_GET['schedule_id'] : 0;
$selectedScheduleId = 0;

if (!empty($schedules)) {
    $validIds = array_map(fn($s) => (int)$s['schedule_id'], $schedules);
    if ($requestedScheduleId > 0 && in_array($requestedScheduleId, $validIds, true)) {
        $selectedScheduleId = $requestedScheduleId;
    } else {
        $selectedScheduleId = (int)$schedules[0]['schedule_id'];
    }
}

include __DIR__ . '/layout/header.php';
?>

<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Book Passenger Bus Ticket</h1>
            <p>Search proposed scheduled departures on our 33-seater coach, select up to 6 seats across VIP, Executive, or Standard cabins, and pay within the 10-minute hold window.</p>
        </div>
        <div class="action-row">
            <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/private_rental.php">Need Full Bus Hire?</a>
        </div>
    </div>
</section>

<div class="container section">
    <!-- Step 1: Route, Date & Schedule Filter -->
    <div class="card" style="margin-bottom: 1.5rem;">
        <form method="GET" action="<?= BASE_URL ?>/views/book_ticket.php" id="routeFilterForm" class="booking-filter-bar">
            <div class="form-group" style="margin:0;">
                <label for="routeFilter">1. Select Corridor</label>
                <select name="route_id" id="routeFilter">
                    <option value="0">All Active Corridors</option>
                    <?php foreach ($routes as $r): ?>
                        <option value="<?= (int)$r['route_id'] ?>" <?= ($selectedRouteId === (int)$r['route_id']) ? 'selected' : '' ?>>
                            <?= e($r['origin']) ?> → <?= e($r['destination']) ?> (<?= e($r['estimated_duration']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label for="travelDateFilter">2. Travel Date (optional)</label>
                <input type="date" name="date" id="travelDateFilter" value="<?= e($selectedDate) ?>" min="<?= e(date('Y-m-d')) ?>">
            </div>

            <div class="form-group" style="margin:0;">
                <label for="scheduleSelect">3. Choose Departure Schedule</label>
                <select name="schedule_id" id="scheduleSelect">
                    <?php if (empty($schedules)): ?>
                        <option value="0">No scheduled departures match your search</option>
                    <?php else: ?>
                        <?php foreach ($schedules as $sch): ?>
                            <option value="<?= (int)$sch['schedule_id'] ?>" <?= ($selectedScheduleId === (int)$sch['schedule_id']) ? 'selected' : '' ?>>
                                <?= e($sch['origin']) ?> → <?= e($sch['destination']) ?> · <?= e(date('D, M j, Y · g:i A', strtotime($sch['departure_datetime']))) ?> · <?= (int)$sch['available_seats'] ?>/33 open<?= !empty($sch['min_fare']) ? ' · From GH₵ ' . number_format((float)$sch['min_fare'], 2) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="action-row">
                <button type="submit" class="btn btn-primary">Search</button>
                <button type="button" id="refreshSeatsBtn" class="btn btn-secondary">Refresh Map</button>
            </div>
        </form>
        <?php if ($selectedDate !== ''): ?>
            <p class="muted" style="margin-top:0.75rem;font-size:0.85rem;">Showing departures on <strong><?= e(date('D, M j, Y', strtotime($selectedDate))) ?></strong>. <a href="<?= BASE_URL ?>/views/book_ticket.php<?= $selectedRouteId > 0 ? '?route_id=' . $selectedRouteId : '' ?>" style="text-decoration:underline;">Clear date filter</a></p>
        <?php endif; ?>
    </div>

    <?php if (empty($schedules)): ?>
        <div class="empty-state">
            <h3 style="margin-bottom:0.4rem;">No Scheduled Departures Found</h3>
            <p style="margin-bottom:1rem;">There are currently no upcoming departures matching your filter. Try viewing all corridors or clearing the date filter.</p>
            <div class="action-row" style="justify-content:center;">
                <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/views/book_ticket.php">Show All Upcoming Trips</a>
                <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/private_rental.php">Request Private Bus Hire</a>
            </div>
        </div>
    <?php else: ?>
        <div class="booking-workspace">
            <!-- Left: Interactive 33-Seater Coach Map -->
            <div class="card">
                <div class="card-top">
                    <h3>Choose Your Seat(s) — 33-Seater Coach</h3>
                    <span class="badge badge-gold" id="holdWindowBadge">Hold Window: 10 mins</span>
                </div>

                <!-- Dynamic Ticket Class Legend (populated safely from DB via JS) -->
                <div id="classLegend" class="class-legend"></div>

                <!-- Seat Availability Status Legend -->
                <div class="status-legend">
                    <span><i class="swatch swatch-avail"></i> Available</span>
                    <span><i class="swatch swatch-selected"></i> Selected</span>
                    <span><i class="swatch swatch-held"></i> Temporarily Held</span>
                    <span><i class="swatch swatch-booked"></i> Booked</span>
                    <span><i class="swatch swatch-unavailable"></i> Unavailable</span>
                </div>

                <!-- Bus Chassis Container -->
                <div class="bus-chassis">
                    <div class="bus-front">
                        <span class="door-tag">ENTRANCE DOOR</span>
                        <span class="driver-tag">DRIVER CABIN</span>
                    </div>
                    <div id="busSeatGrid" class="bus-seat-grid">
                        <p class="muted">Loading 33-seat cabin configuration...</p>
                    </div>
                </div>
            </div>

            <!-- Right: Passenger Details & Live Hold Summary -->
            <div class="card booking-sidebar">
                <div class="card-top">
                    <h3>Booking Summary &amp; Hold</h3>
                    <span class="muted" style="font-size:0.82rem;">Up to 6 seats</span>
                </div>
                <div id="tripSummaryBox" class="summary-meta">
                    <p class="muted">Select a departure schedule to view details.</p>
                </div>

                <div class="selected-seats-box">
                    <strong>Selected Seats (<span id="selectedCount">0</span>/6):</strong>
                    <div id="selectedSeatsList" class="selected-pills">
                        <span class="muted">No seats selected yet. Click available seats on the bus map.</span>
                    </div>
                </div>

                <div class="total-bar tabular-nums">
                    <span>Total Fare</span>
                    <strong id="totalFareDisplay">GH₵ 0.00</strong>
                </div>

                <?php if (!is_logged_in()): ?>
                    <div class="alert alert-warning" style="margin-top:0.75rem;">
                        Please <a href="<?= BASE_URL ?>/views/login.php" style="font-weight:700;text-decoration:underline;">sign in</a> or <a href="<?= BASE_URL ?>/views/register.php" style="font-weight:700;text-decoration:underline;">create an account</a> to reserve your selected seats.
                    </div>
                <?php else: ?>
                    <form method="POST" action="<?= BASE_URL ?>/actions/create_booking_action.php" id="holdBookingForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="schedule_id" id="formScheduleId" value="<?= (int)$selectedScheduleId ?>">
                        <input type="hidden" name="selected_seats" id="formSelectedSeats" value="">

                        <div class="form-group">
                            <label for="paxName">Lead Passenger Full Name</label>
                            <input id="paxName" type="text" name="passenger_name" required maxlength="100" value="<?= e($_SESSION['user_name'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label for="paxPhone">Passenger Phone Number</label>
                            <input id="paxPhone" type="tel" name="passenger_phone" required maxlength="20" value="<?= e($_SESSION['user_contact'] ?? '') ?>" placeholder="054XXXXXXX">
                        </div>

                        <div class="form-group">
                            <label for="paxEmail">Passenger Email (for E-Ticket)</label>
                            <input id="paxEmail" type="email" name="passenger_email" required maxlength="100" value="<?= e($_SESSION['user_email'] ?? '') ?>">
                        </div>

                        <button type="submit" id="proceedHoldBtn" class="btn btn-primary btn-block" disabled>
                            Hold Selected Seat(s) &amp; Continue
                        </button>
                    </form>
                <?php endif; ?>
                <p class="muted" style="font-size:0.78rem;margin-top:0.85rem;">Demonstration fares and schedules are for academic evaluation and Paystack test payments only.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    window.PST_BASE_URL = <?= json_encode(BASE_URL) ?>;
    window.PST_INITIAL_SCHEDULE = <?= (int)$selectedScheduleId ?>;
</script>
<script src="<?= BASE_URL ?>/js/booking.js"></script>

<?php include __DIR__ . '/layout/footer.php'; ?>