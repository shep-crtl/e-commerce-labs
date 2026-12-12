<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/TransportController.php';

$routes = get_active_routes_ctr();
$selectedRouteId = isset($_GET['route_id']) ? (int)$_GET['route_id'] : 0;
$schedules = get_upcoming_schedules_ctr($selectedRouteId > 0 ? $selectedRouteId : null);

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

<div class="container section">
    <div class="section-head">
        <span class="badge badge-gold">Stage 2 • Interactive 33-Seater Seat Reservation</span>
        <h2>Book Passenger Bus Ticket</h2>
        <p class="muted">Select your route, departure schedule, and exact seat(s) on our 33-seater executive coach. Sample schedules and fares marked <strong>[DEMO]</strong> are demonstration entries.</p>
    </div>

    <!-- Step 1: Route & Schedule Filter -->
    <div class="card" style="margin-bottom: 1.5rem;">
        <form method="GET" action="<?= BASE_URL ?>/views/book_ticket.php" id="routeFilterForm" class="booking-filter-bar">
            <div class="form-group" style="margin:0;">
                <label for="routeFilter">1. Filter by Corridor</label>
                <select name="route_id" id="routeFilter">
                    <option value="0">All Active Corridors (Ho ↔ Accra, Ho ↔ Aflao)</option>
                    <?php foreach ($routes as $r): ?>
                        <option value="<?= (int)$r['route_id'] ?>" <?= ($selectedRouteId === (int)$r['route_id']) ? 'selected' : '' ?>>
                            <?= e($r['origin']) ?> → <?= e($r['destination']) ?> (<?= e($r['estimated_duration']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group" style="margin:0;">
                <label for="scheduleSelect">2. Select Departure Date & Time</label>
                <select name="schedule_id" id="scheduleSelect">
                    <?php if (empty($schedules)): ?>
                        <option value="0">No scheduled departures available for this corridor</option>
                    <?php else: ?>
                        <?php foreach ($schedules as $sch): ?>
                            <option value="<?= (int)$sch['schedule_id'] ?>" <?= ($selectedScheduleId === (int)$sch['schedule_id']) ? 'selected' : '' ?>>
                                <?= e($sch['origin']) ?> → <?= e($sch['destination']) ?> | <?= e(date('D, M j, Y - g:i A', strtotime($sch['departure_datetime']))) ?> <?= ((int)$sch['is_demo'] === 1) ? '[DEMO]' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div>
                <button type="button" id="refreshSeatsBtn" class="btn btn-outline-dark">Refresh Seat Map</button>
            </div>
        </form>
    </div>

    <?php if (empty($schedules)): ?>
        <div class="alert alert-warning">There are currently no scheduled departures matching your filter. Please select another corridor or check back later.</div>
    <?php else: ?>
        <div class="booking-workspace">
            <!-- Left: Interactive 33-Seater Coach Map -->
            <div class="card">
                <div class="card-top">
                    <h3>3. Choose Your Seat(s) on the 33-Seater Coach</h3>
                    <span class="badge" id="holdWindowBadge">Hold Window: 10 mins</span>
                </div>

                <!-- Dynamic Ticket Class Legend (populated safely from DB via JS) -->
                <div id="classLegend" class="class-legend"></div>

                <!-- Seat Availability Status Legend -->
                <div class="status-legend">
                    <span><i class="swatch swatch-avail"></i> Available</span>
                    <span><i class="swatch swatch-selected"></i> Selected</span>
                    <span><i class="swatch swatch-held"></i> Temporarily Held</span>
                    <span><i class="swatch swatch-booked"></i> Booked</span>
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
                <h3>4. Booking Summary & Hold</h3>
                <div id="tripSummaryBox" class="summary-meta">
                    <p class="muted">Select a departure schedule to view details.</p>
                </div>

                <div class="selected-seats-box">
                    <strong>Selected Seats (<span id="selectedCount">0</span>/6):</strong>
                    <div id="selectedSeatsList" class="selected-pills">
                        <span class="muted">No seats selected yet. Click available seats on the bus map.</span>
                    </div>
                </div>

                <div class="total-bar">
                    <span>Total Fare:</span>
                    <strong id="totalFareDisplay">GH₵ 0.00</strong>
                </div>

                <?php if (!is_logged_in()): ?>
                    <div class="alert alert-warning" style="margin-top:1rem;">
                        Please <a href="<?= BASE_URL ?>/views/login.php">log in</a> or <a href="<?= BASE_URL ?>/views/register.php">register</a> to lock your selected seats.
                    </div>
                <?php else: ?>
                    <form method="POST" action="<?= BASE_URL ?>/actions/create_booking_action.php" id="holdBookingForm">
                        <?= csrf_field() ?>
                        <input type="hidden" name="schedule_id" id="formScheduleId" value="<?= (int)$selectedScheduleId ?>">
                        <input type="hidden" name="selected_seats" id="formSelectedSeats" value="">

                        <div class="form-group">
                            <label>Lead Passenger Full Name</label>
                            <input type="text" name="passenger_name" required value="<?= e($_SESSION['user_name'] ?? '') ?>">
                        </div>

                        <div class="form-group">
                            <label>Passenger Phone Number</label>
                            <input type="text" name="passenger_phone" required value="<?= e($_SESSION['user_contact'] ?? '') ?>" placeholder="024XXXXXXX">
                        </div>

                        <div class="form-group">
                            <label>Passenger Email (for E-Ticket)</label>
                            <input type="email" name="passenger_email" required value="<?= e($_SESSION['user_email'] ?? '') ?>">
                        </div>

                        <button type="submit" id="proceedHoldBtn" class="btn btn-primary btn-block" disabled>
                            Hold Selected Seat(s) & Continue
                        </button>
                    </form>
                <?php endif; ?>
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