<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of HTML table escaping helper function.
 * - Minor anchor navigation styling for dashboard sections.
 *
 * Independently developed:
 * - Operations management dashboard for routes, fares, schedules, and fleet.
 * - Booking, payment, and customer enquiry monitoring views.
 */

require_once __DIR__.'/../../core/core.php';
require_admin();
require_once __DIR__.'/../../classes/AdminOperations.php';
require_once __DIR__.'/../../classes/BookingClass.php';
require_once __DIR__.'/../../classes/RentalClass.php';

(new BookingClass())->releaseExpiredHolds();
(new RentalClass())->expireQuotes();

$db = new AdminOperations();
$allowedSections = ['overview','routes','fares','schedules','bookings','availability','payments','reviews','enquiries'];
$section = (isset($_GET['section']) && is_string($_GET['section']) && in_array($_GET['section'], $allowedSections, true)) ? $_GET['section'] : 'overview';

// Live database counts (never fabricated)
$cntBookingsConfirmed = (int)$db->rows("SELECT COUNT(*) AS n FROM pst_bookings WHERE status='confirmed'")[0]['n'];
$cntBookingsTotal     = (int)$db->rows("SELECT COUNT(*) AS n FROM pst_bookings")[0]['n'];
$cntRentalsPending    = (int)$db->rows("SELECT COUNT(*) AS n FROM pst_private_rentals WHERE rental_status='pending_review'")[0]['n'];
$cntRentalsQuoted     = (int)$db->rows("SELECT COUNT(*) AS n FROM pst_private_rentals WHERE rental_status='quoted_awaiting_payment'")[0]['n'];
$cntRentalsActive     = (int)$db->rows("SELECT COUNT(*) AS n FROM pst_private_rentals WHERE rental_status IN ('confirmed_paid','completed')")[0]['n'];
$cntRentalsTotal      = (int)$db->rows("SELECT COUNT(*) AS n FROM pst_private_rentals")[0]['n'];
$cntTripsUpcoming     = (int)$db->rows("SELECT COUNT(*) AS n FROM pst_schedules WHERE status='scheduled' AND departure_datetime>NOW()")[0]['n'];
$cntReviewsPending    = (int)$db->rows("SELECT COUNT(*) AS n FROM pst_payment_reviews WHERE review_status<>'resolved'")[0]['n'];
$cntEnquiriesOpen     = (int)$db->rows("SELECT COUNT(*) AS n FROM pst_enquiries WHERE status='open'")[0]['n'];
$payStats             = $db->rows("SELECT currency, COALESCE(SUM(amount),0) AS received, COUNT(*) AS transactions FROM pst_payments WHERE gateway_status='success' GROUP BY currency");

$routes  = $db->rows('SELECT * FROM pst_routes ORDER BY route_id ASC');
$classes = $db->rows('SELECT tc.*, MIN(bsc.seat_number) AS min_seat, MAX(bsc.seat_number) AS max_seat, COUNT(bsc.seat_number) AS seat_count FROM pst_ticket_classes tc LEFT JOIN pst_bus_seat_config bsc USING(class_id) GROUP BY tc.class_id ORDER BY tc.class_id ASC');

$formStart = static function(string $op, int $id = 0, string $sec = 'overview'): string {
    return '<form method="post" action="' . BASE_URL . '/actions/admin_operations.php">'
         . csrf_field()
         . '<input type="hidden" name="op" value="' . e($op) . '">'
         . '<input type="hidden" name="id" value="' . $id . '">'
         . '<input type="hidden" name="section" value="' . e($sec) . '">';
};

include __DIR__.'/../layout/header.php';
?>
<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>PAM-SHEPHERD Operations Dashboard</h1>
            <p>Coordinate routes, cabin fares, scheduled departures, private charter quotations, single-bus availability, verified payments, and customer enquiries.</p>
        </div>
        <div class="action-row">
            <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/availability.php">Public Calendar</a>
            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/views/admin/rentals.php">Private Rentals<?= $cntRentalsPending > 0 ? ' (' . $cntRentalsPending . ' Pending)' : '' ?></a>
        </div>
    </div>
</section>

<div class="container">
    <div class="admin-shell">
        <aside class="admin-sidebar" aria-label="Operations Navigation">
            <div class="admin-sidebar-title">Dashboard</div>
            <nav class="admin-nav-list">
                <a class="admin-nav-link<?= $section === 'overview' ? ' is-active' : '' ?>" href="?section=overview"><span>Overview</span></a>
                <a class="admin-nav-link<?= $section === 'availability' ? ' is-active' : '' ?>" href="?section=availability"><span>Availability &amp; Maintenance</span></a>
                <div class="admin-nav-divider"></div>
                <div class="admin-sidebar-title">Passenger Operations</div>
                <a class="admin-nav-link<?= $section === 'routes' ? ' is-active' : '' ?>" href="?section=routes"><span>Routes</span><span class="nav-count"><?= count($routes) ?></span></a>
                <a class="admin-nav-link<?= $section === 'fares' ? ' is-active' : '' ?>" href="?section=fares"><span>Ticket Classes &amp; Fares</span></a>
                <a class="admin-nav-link<?= $section === 'schedules' ? ' is-active' : '' ?>" href="?section=schedules"><span>Trip Schedules</span><span class="nav-count"><?= $cntTripsUpcoming ?></span></a>
                <a class="admin-nav-link<?= $section === 'bookings' ? ' is-active' : '' ?>" href="?section=bookings"><span>Passenger Bookings</span><span class="nav-count"><?= $cntBookingsTotal ?></span></a>
                <div class="admin-nav-divider"></div>
                <div class="admin-sidebar-title">Private Charter &amp; Finance</div>
                <a class="admin-nav-link" href="<?= BASE_URL ?>/views/admin/rentals.php"><span>Private Rentals</span><?php if ($cntRentalsPending > 0): ?><span class="nav-count alert-count"><?= $cntRentalsPending ?></span><?php else: ?><span class="nav-count"><?= $cntRentalsTotal ?></span><?php endif; ?></a>
                <a class="admin-nav-link<?= $section === 'payments' ? ' is-active' : '' ?>" href="?section=payments"><span>Payments</span></a>
                <a class="admin-nav-link<?= $section === 'reviews' ? ' is-active' : '' ?>" href="?section=reviews"><span>Payment Reviews</span><?php if ($cntReviewsPending > 0): ?><span class="nav-count alert-count"><?= $cntReviewsPending ?></span><?php endif; ?></a>
                <a class="admin-nav-link<?= $section === 'enquiries' ? ' is-active' : '' ?>" href="?section=enquiries"><span>Enquiries</span><?php if ($cntEnquiriesOpen > 0): ?><span class="nav-count alert-count"><?= $cntEnquiriesOpen ?></span><?php endif; ?></a>
            </nav>
        </aside>

        <div class="admin-content">
            <?php if ($section === 'overview'): ?>
                <div class="kpi-strip">
                    <div class="kpi-cell is-accent">
                        <div class="kpi-label">Private Hire Pending</div>
                        <div class="kpi-value"><?= $cntRentalsPending ?></div>
                        <div class="kpi-sub"><?= $cntRentalsQuoted ?> quoted · <?= $cntRentalsActive ?> paid/done</div>
                    </div>
                    <div class="kpi-cell">
                        <div class="kpi-label">Confirmed Bookings</div>
                        <div class="kpi-value"><?= $cntBookingsConfirmed ?></div>
                        <div class="kpi-sub"><?= $cntBookingsTotal ?> total records</div>
                    </div>
                    <div class="kpi-cell">
                        <div class="kpi-label">Upcoming Trips</div>
                        <div class="kpi-value"><?= $cntTripsUpcoming ?></div>
                        <div class="kpi-sub">33-seat scheduled trips</div>
                    </div>
                    <div class="kpi-cell">
                        <div class="kpi-label">Attention Needed</div>
                        <div class="kpi-value"><?= $cntReviewsPending + $cntEnquiriesOpen ?></div>
                        <div class="kpi-sub"><?= $cntReviewsPending ?> reviews · <?= $cntEnquiriesOpen ?> enquiries</div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-top">
                        <h2>Gross Verified Test Receipts</h2>
                        <span class="badge badge-demo">Includes Items Under Review · Not Net Revenue</span>
                    </div>
                    <?php if (!$payStats): ?>
                        <div class="empty-state">No verified Paystack test payments recorded yet.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Currency</th><th style="text-align:right;">Verified Transactions</th><th style="text-align:right;">Gross Amount Received</th></tr>
                                </thead>
                                <tbody class="tabular-nums">
                                    <?php foreach ($payStats as $ps): ?>
                                        <tr>
                                            <td><strong><?= e($ps['currency']) ?></strong></td>
                                            <td style="text-align:right;"><?= (int)$ps['transactions'] ?></td>
                                            <td style="text-align:right;"><strong><?= e($ps['currency']) ?> <?= number_format((float)$ps['received'], 2) ?></strong></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <?php
                    $recentBookings = $db->rows("SELECT b.booking_ref, b.passenger_name, b.total_amount, b.status, b.created_at, r.origin, r.destination, s.departure_datetime FROM pst_bookings b JOIN pst_schedules s USING(schedule_id) JOIN pst_routes r USING(route_id) ORDER BY b.booking_id DESC LIMIT 6");
                    $recentRentals  = $db->rows("SELECT rental_ref, contact_name, pickup_location, destination, start_datetime, total_quoted_amount, rental_status FROM pst_private_rentals ORDER BY rental_id DESC LIMIT 5");
                ?>
                <div class="grid-2">
                    <div class="card">
                        <div class="card-top">
                            <h3>Recent Private Rental Requests</h3>
                            <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/admin/rentals.php">Manage All</a>
                        </div>
                        <?php if (!$recentRentals): ?>
                            <div class="empty-state">No rental requests yet.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead><tr><th>Ref &amp; Hirer</th><th>Route</th><th>Status</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($recentRentals as $rr): ?>
                                            <tr>
                                                <td><strong><?= e($rr['rental_ref']) ?></strong><br><span class="muted" style="font-size:0.8rem;"><?= e($rr['contact_name']) ?></span></td>
                                                <td><?= e($rr['pickup_location']) ?> → <?= e($rr['destination']) ?></td>
                                                <td><span class="badge <?= e(pst_status_badge_class($rr['rental_status'])) ?>"><?= e(pst_status_label($rr['rental_status'])) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="card">
                        <div class="card-top">
                            <h3>Recent Passenger Bookings</h3>
                            <a class="btn btn-secondary btn-sm" href="?section=bookings">View All</a>
                        </div>
                        <?php if (!$recentBookings): ?>
                            <div class="empty-state">No passenger bookings yet.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead><tr><th>Ref &amp; Passenger</th><th>Trip</th><th>Status</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($recentBookings as $rb): ?>
                                            <tr>
                                                <td><strong><?= e($rb['booking_ref']) ?></strong><br><span class="muted" style="font-size:0.8rem;"><?= e($rb['passenger_name']) ?></span></td>
                                                <td><?= e($rb['origin']) ?> → <?= e($rb['destination']) ?><br><span class="muted" style="font-size:0.8rem;">GH₵ <?= number_format((float)$rb['total_amount'], 2) ?></span></td>
                                                <td><span class="badge <?= e(pst_status_badge_class($rb['status'])) ?>"><?= e(pst_status_label($rb['status'])) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($section === 'routes'): ?>
                <div class="card">
                    <div class="card-top">
                        <h2>Passenger Corridors &amp; Routes</h2>
                        <span class="muted tabular-nums" style="font-size:0.84rem;"><?= count($routes) ?> route<?= count($routes) === 1 ? '' : 's' ?></span>
                    </div>

                    <?= $formStart('route', 0, 'routes') ?>
                        <div class="admin-form-inline">
                            <div class="form-group">
                                <label for="rtOrigin">Origin Town</label>
                                <input id="rtOrigin" name="origin" placeholder="e.g., Ho" required maxlength="80">
                            </div>
                            <div class="form-group">
                                <label for="rtDest">Destination Town</label>
                                <input id="rtDest" name="destination" placeholder="e.g., Kumasi" required maxlength="80">
                            </div>
                            <div class="form-group">
                                <label for="rtDist">Distance (km, optional)</label>
                                <input id="rtDist" name="distance_km" type="number" min="1" step="0.1" placeholder="165.0">
                            </div>
                            <div class="form-group">
                                <label for="rtDur">Estimated Duration</label>
                                <input id="rtDur" name="duration" placeholder="e.g., 3 hrs 30 mins" required maxlength="40">
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary">Add Route</button>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr><th>Corridor</th><th>Distance</th><th>Estimated Duration</th><th>Status</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($routes as $r): ?>
                                    <tr>
                                        <td><strong><?= e($r['origin']) ?> → <?= e($r['destination']) ?></strong></td>
                                        <td class="tabular-nums"><?= $r['distance_km'] !== null ? e($r['distance_km']) . ' km' : '—' ?></td>
                                        <td><?= e($r['estimated_duration']) ?></td>
                                        <td><span class="badge <?= (int)$r['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>"><?= (int)$r['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                                        <td>
                                            <?= $formStart('toggle_route', (int)$r['route_id'], 'routes') ?>
                                                <button type="submit" class="btn btn-secondary btn-sm"><?= (int)$r['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($section === 'fares'): ?>
                <div class="card">
                    <div class="card-top">
                        <h2>33-Seater Cabin Classes</h2>
                        <span class="muted" style="font-size:0.84rem;">33 physical seats</span>
                    </div>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Cabin Class</th><th>Seat Numbers</th><th>Seat Count</th><th>Included Amenities</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($classes as $c): ?>
                                    <?php $safeCol = preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $c['badge_color']) ? $c['badge_color'] : '#1e3a5f'; ?>
                                    <tr>
                                        <td><span class="badge badge-muted" style="border-left:4px solid <?= e($safeCol) ?>;"><?= e($c['class_name']) ?></span></td>
                                        <td class="tabular-nums"><strong>Seats <?= (int)$c['min_seat'] ?>–<?= (int)$c['max_seat'] ?></strong></td>
                                        <td class="tabular-nums"><?= (int)$c['seat_count'] ?> seats</td>
                                        <td><?= e($c['description']) ?></td>
                                        <td><span class="badge <?= (int)$c['is_active'] === 1 ? 'badge-success' : 'badge-muted' ?>"><?= (int)$c['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-top">
                        <h2>Route Fare Matrix (Demonstration Rates)</h2>
                        <span class="muted" style="font-size:0.84rem;">Currency: GHS</span>
                    </div>

                    <?= $formStart('fare', 0, 'fares') ?>
                        <div class="admin-form-inline">
                            <div class="form-group">
                                <label for="fareRoute">Route</label>
                                <select id="fareRoute" name="id">
                                    <?php foreach ($routes as $r): ?>
                                        <option value="<?= (int)$r['route_id'] ?>"><?= e($r['origin'] . ' → ' . $r['destination']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="fareClass">Ticket Class</label>
                                <select id="fareClass" name="class_id">
                                    <?php foreach ($classes as $c): ?>
                                        <option value="<?= (int)$c['class_id'] ?>"><?= e($c['class_name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="fareAmt">Fare Amount (GHS)</label>
                                <input id="fareAmt" name="fare" type="number" min="0.01" step="0.01" required placeholder="95.00">
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary">Save Route Fare</button>
                            </div>
                        </div>
                    </form>

                    <?php $fares = $db->rows('SELECT r.origin, r.destination, c.class_name, p.fare_amount FROM pst_route_class_prices p JOIN pst_routes r USING(route_id) JOIN pst_ticket_classes c USING(class_id) ORDER BY r.route_id ASC, c.class_id ASC'); ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead><tr><th>Corridor</th><th>Cabin Class</th><th style="text-align:right;">Fare (GHS)</th></tr></thead>
                            <tbody class="tabular-nums">
                                <?php foreach ($fares as $f): ?>
                                    <tr>
                                        <td><strong><?= e($f['origin']) ?> → <?= e($f['destination']) ?></strong></td>
                                        <td><?= e($f['class_name']) ?></td>
                                        <td style="text-align:right;"><strong>GH₵ <?= number_format((float)$f['fare_amount'], 2) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($section === 'schedules'): ?>
                <div class="card">
                    <div class="card-top">
                        <h2>Schedule a Passenger Departure (Ghana Time)</h2>
                        <span class="muted" style="font-size:0.84rem;">Single-bus conflict protected</span>
                    </div>

                    <?= $formStart('schedule', 0, 'schedules') ?>
                        <div class="admin-form-inline">
                            <div class="form-group">
                                <label for="schRoute">Active Route</label>
                                <select id="schRoute" name="id">
                                    <?php foreach ($routes as $r): if ((int)$r['is_active'] !== 1) continue; ?>
                                        <option value="<?= (int)$r['route_id'] ?>"><?= e($r['origin'] . ' → ' . $r['destination']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="schStart">Departure Date &amp; Time</label>
                                <input id="schStart" name="start" type="datetime-local" required>
                            </div>
                            <div class="form-group">
                                <label for="schEnd">Estimated Arrival Date &amp; Time</label>
                                <input id="schEnd" name="end" type="datetime-local" required>
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary">Create Trip</button>
                            </div>
                        </div>
                    </form>

                    <?php
                        $schedulesList = $db->rows(
                            "SELECT s.*, r.origin, r.destination,
                                    (SELECT COUNT(*) FROM pst_booking_seats bs WHERE bs.schedule_id = s.schedule_id AND bs.seat_status = 'confirmed') AS confirmed_seats,
                                    (SELECT COUNT(*) FROM pst_booking_seats bs WHERE bs.schedule_id = s.schedule_id AND bs.active_seat_lock = 1) AS active_seats
                             FROM pst_schedules s
                             JOIN pst_routes r USING(route_id)
                             ORDER BY s.departure_datetime DESC
                             LIMIT 100"
                        );
                    ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr><th>Corridor</th><th>Departure</th><th>Est. Arrival</th><th>Seats Sold</th><th>Status</th><th>Actions</th></tr>
                            </thead>
                            <tbody class="tabular-nums">
                                <?php foreach ($schedulesList as $s): ?>
                                    <tr>
                                        <td><strong><?= e($s['origin']) ?> → <?= e($s['destination']) ?></strong></td>
                                        <td><?= e(pst_format_dt($s['departure_datetime'])) ?></td>
                                        <td><?= e(pst_format_dt($s['estimated_arrival_datetime'])) ?></td>
                                        <td><?= (int)$s['confirmed_seats'] ?> / 33 confirmed</td>
                                        <td><span class="badge <?= e(pst_status_badge_class($s['status'])) ?>"><?= e(pst_status_label($s['status'])) ?></span></td>
                                        <td>
                                            <div class="action-row">
                                                <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/admin/manifest.php?id=<?= (int)$s['schedule_id'] ?>">Manifest</a>
                                                <?php if ($s['status'] === 'scheduled' && strtotime($s['departure_datetime']) > time() && (int)$s['active_seats'] === 0): ?>
                                                    <?= $formStart('cancel_trip', (int)$s['schedule_id'], 'schedules') ?>
                                                        <button type="submit" class="btn btn-danger btn-sm">Cancel Trip</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($section === 'bookings'): ?>
                <?php
                    $bookingsList = $db->rows(
                        "SELECT b.booking_id, b.booking_ref, b.passenger_name, b.passenger_phone, b.total_amount, b.status, b.created_at,
                                r.origin, r.destination, s.departure_datetime, s.schedule_id,
                                (SELECT GROUP_CONCAT(bs.seat_number ORDER BY bs.seat_number SEPARATOR ', ') FROM pst_booking_seats bs WHERE bs.booking_id = b.booking_id) AS seat_list
                         FROM pst_bookings b
                         JOIN pst_schedules s USING(schedule_id)
                         JOIN pst_routes r USING(route_id)
                         ORDER BY b.booking_id DESC
                         LIMIT 100"
                    );
                ?>
                <div class="card">
                    <div class="card-top">
                        <h2>Passenger Bookings (Latest 100)</h2>
                        <span class="badge badge-navy"><?= count($bookingsList) ?> Record<?= count($bookingsList) === 1 ? '' : 's' ?></span>
                    </div>
                    <?php if (!$bookingsList): ?>
                        <div class="empty-state">No passenger bookings recorded yet.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Booking Ref</th><th>Passenger</th><th>Trip &amp; Departure</th><th>Seat(s)</th><th style="text-align:right;">Total</th><th>Status</th><th>Booked</th></tr>
                                </thead>
                                <tbody class="tabular-nums">
                                    <?php foreach ($bookingsList as $b): ?>
                                        <tr>
                                            <td><strong><?= e($b['booking_ref']) ?></strong></td>
                                            <td><?= e($b['passenger_name']) ?><br><span class="muted" style="font-size:0.8rem;"><?= e($b['passenger_phone']) ?></span></td>
                                            <td><?= e($b['origin']) ?> → <?= e($b['destination']) ?><br><span class="muted" style="font-size:0.8rem;"><?= e(pst_format_dt($b['departure_datetime'])) ?></span></td>
                                            <td><?= e($b['seat_list'] ?: '—') ?></td>
                                            <td style="text-align:right;">GH₵ <?= number_format((float)$b['total_amount'], 2) ?></td>
                                            <td><span class="badge <?= e(pst_status_badge_class($b['status'])) ?>"><?= e(pst_status_label($b['status'])) ?></span></td>
                                            <td><?= e(pst_format_dt($b['created_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($section === 'availability'): ?>
                <div class="card">
                    <div class="card-top">
                        <h2>Block Maintenance or Company Use Period</h2>
                        <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/availability.php">Open Calendar View</a>
                    </div>
                    <?= $formStart('maintenance', 0, 'availability') ?>
                        <div class="admin-form-inline">
                            <div class="form-group">
                                <label for="allocType">Block Category</label>
                                <select id="allocType" name="allocation_type">
                                    <option value="maintenance">Maintenance</option>
                                    <option value="company_use">Company Use</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="allocStart">Start (Ghana Time)</label>
                                <input id="allocStart" type="datetime-local" name="start" required>
                            </div>
                            <div class="form-group">
                                <label for="allocEnd">End (Ghana Time)</label>
                                <input id="allocEnd" type="datetime-local" name="end" required>
                            </div>
                            <div class="form-group">
                                <label for="allocNotes">Reason / Notes</label>
                                <input id="allocNotes" name="notes" maxlength="255" required placeholder="e.g., Scheduled engine servicing">
                            </div>
                            <div>
                                <button type="submit" class="btn btn-primary">Block Period</button>
                            </div>
                        </div>
                    </form>

                    <?php $blocked = $db->rows("SELECT * FROM pst_bus_allocations WHERE allocation_type IN ('maintenance','company_use') AND status='active' ORDER BY start_datetime ASC"); ?>
                    <h3 style="margin:1rem 0 0.65rem;">Active Maintenance &amp; Company Use Blocks</h3>
                    <?php if (!$blocked): ?>
                        <div class="empty-state">No active maintenance or company use periods blocked.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead><tr><th>Category</th><th>Start</th><th>End</th><th>Reason</th><th>Action</th></tr></thead>
                                <tbody>
                                    <?php foreach ($blocked as $m): ?>
                                        <tr>
                                            <td><span class="badge badge-muted"><?= e(pst_status_label($m['allocation_type'])) ?></span></td>
                                            <td><?= e(pst_format_dt($m['start_datetime'])) ?></td>
                                            <td><?= e(pst_format_dt($m['end_datetime'])) ?></td>
                                            <td><?= e($m['notes']) ?></td>
                                            <td>
                                                <?= $formStart('release_maintenance', (int)$m['allocation_id'], 'availability') ?>
                                                    <button type="submit" class="btn btn-secondary btn-sm">Release Period</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <?php $activeAllocs = $db->rows("SELECT allocation_type, start_datetime, end_datetime, notes FROM pst_bus_allocations WHERE status='active' AND end_datetime>=NOW() ORDER BY start_datetime ASC LIMIT 40"); ?>
                <div class="card">
                    <div class="card-top">
                        <h3>Upcoming Single-Bus Allocations</h3>
                        <span class="badge badge-navy"><?= count($activeAllocs) ?> Active</span>
                    </div>
                    <?php if (!$activeAllocs): ?>
                        <div class="empty-state">No upcoming vehicle allocations scheduled.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead><tr><th>Allocation Type</th><th>Start</th><th>End</th><th>Notes</th></tr></thead>
                                <tbody>
                                    <?php foreach ($activeAllocs as $al): ?>
                                        <tr>
                                            <td><span class="badge <?= $al['allocation_type'] === 'private_rental' ? 'badge-gold' : ($al['allocation_type'] === 'scheduled_trip' ? 'badge-teal' : 'badge-muted') ?>"><?= e(pst_status_label($al['allocation_type'])) ?></span></td>
                                            <td><?= e(pst_format_dt($al['start_datetime'])) ?></td>
                                            <td><?= e(pst_format_dt($al['end_datetime'])) ?></td>
                                            <td><?= e($al['notes'] ?: '—') ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($section === 'payments'): ?>
                <?php
                    $paymentsList = $db->rows(
                        "SELECT p.paystack_reference, p.payment_for, p.amount, p.currency, p.channel, p.gateway_status, p.verified_at,
                                c.customer_name, b.booking_ref, r.rental_ref
                         FROM pst_payments p
                         JOIN pst_customer c USING(customer_id)
                         LEFT JOIN pst_bookings b ON p.booking_id = b.booking_id
                         LEFT JOIN pst_private_rentals r ON p.rental_id = r.rental_id
                         ORDER BY p.pay_id DESC
                         LIMIT 100"
                    );
                ?>
                <div class="card">
                    <div class="card-top">
                        <h2>Verified Paystack Payment Records (Latest 100)</h2>
                        <span class="badge badge-demo">Test Mode Ledger</span>
                    </div>
                    <?php if (!$paymentsList): ?>
                        <div class="empty-state">No verified payments recorded yet.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Gateway Reference</th><th>Category &amp; Ref</th><th>Customer</th><th>Channel</th><th style="text-align:right;">Amount</th><th>Status</th><th>Verified</th></tr>
                                </thead>
                                <tbody class="tabular-nums">
                                    <?php foreach ($paymentsList as $p): ?>
                                        <tr>
                                            <td><strong><?= e($p['paystack_reference']) ?></strong></td>
                                            <td><?= e(pst_status_label($p['payment_for'])) ?><br><span class="muted" style="font-size:0.8rem;"><?= e($p['booking_ref'] ?: ($p['rental_ref'] ?: '—')) ?></span></td>
                                            <td><?= e($p['customer_name']) ?></td>
                                            <td><?= e(pst_status_label((string)($p['channel'] ?: 'online'))) ?></td>
                                            <td style="text-align:right;"><strong><?= e($p['currency']) ?> <?= number_format((float)$p['amount'], 2) ?></strong></td>
                                            <td><span class="badge <?= e(pst_status_badge_class($p['gateway_status'])) ?>"><?= e(pst_status_label($p['gateway_status'])) ?></span></td>
                                            <td><?= e(pst_format_dt($p['verified_at'])) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($section === 'reviews'): ?>
                <?php $reviewsList = $db->rows('SELECT v.*, p.paystack_reference, p.amount, p.currency, p.payment_for, c.customer_name FROM pst_payment_reviews v JOIN pst_payments p USING(pay_id) JOIN pst_customer c ON c.customer_id = p.customer_id ORDER BY v.review_id DESC'); ?>
                <div class="card">
                    <div class="card-top">
                        <h2>Payment Exception Reviews</h2>
                        <span class="badge badge-gold"><?= $cntReviewsPending ?> Pending</span>
                    </div>
                    <p class="muted" style="margin-bottom:1.1rem;">Records manual review actions for late or mismatched verified payments. Updating a status here records administrative handling only; automated refunds are not executed.</p>

                    <?php if (!$reviewsList): ?>
                        <div class="empty-state">No payment exceptions require review.</div>
                    <?php else: ?>
                        <div class="record-list">
                        <?php foreach ($reviewsList as $v): ?>
                            <div class="record-row">
                                <div class="record-head">
                                    <div>
                                        <strong class="tabular-nums"><?= e($v['paystack_reference']) ?></strong>
                                        <span class="muted"> · <?= e($v['customer_name']) ?> · <?= e(pst_status_label($v['payment_for'])) ?></span>
                                    </div>
                                    <span class="badge <?= e(pst_status_badge_class($v['review_status'])) ?>"><?= e(pst_status_label($v['review_status'])) ?></span>
                                </div>
                                <div class="meta-grid">
                                    <div class="meta-item"><small>Amount Received</small><strong class="tabular-nums"><?= e($v['currency']) ?> <?= number_format((float)$v['amount'], 2) ?></strong></div>
                                    <div class="meta-item"><small>Flagged Reason</small><strong><?= e($v['review_reason']) ?></strong></div>
                                    <div class="meta-item"><small>Flagged On</small><strong><?= e(pst_format_dt($v['created_at'])) ?></strong></div>
                                </div>
                                <?= $formStart('review', (int)$v['review_id'], 'reviews') ?>
                                    <div class="form-grid-2">
                                        <div class="form-group">
                                            <label>Review Status</label>
                                            <select name="status">
                                                <?php foreach (['pending_review','refund_initiated','reassignment','resolved'] as $st): ?>
                                                    <option value="<?= e($st) ?>" <?= $st === $v['review_status'] ? 'selected' : '' ?>><?= e(pst_status_label($st)) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Administrator Resolution Notes</label>
                                            <textarea name="notes" rows="2" required placeholder="Document manual follow-up or resolution..."><?= e($v['admin_notes'] ?? '') ?></textarea>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm">Update Review Record</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

            <?php elseif ($section === 'enquiries'): ?>
                <?php $enquiriesList = $db->rows('SELECT * FROM pst_enquiries ORDER BY enquiry_id DESC'); ?>
                <div class="card">
                    <div class="card-top">
                        <h2>Customer Enquiries</h2>
                        <span class="muted tabular-nums" style="font-size:0.84rem;"><?= $cntEnquiriesOpen ?> open</span>
                    </div>
                    <p class="muted" style="margin-bottom:1.1rem;">Replies are recorded internally for operations tracking. Contact the customer directly by phone or email when delivering your response.</p>

                    <?php if (!$enquiriesList): ?>
                        <div class="empty-state">No customer enquiries submitted yet.</div>
                    <?php else: ?>
                        <div class="record-list">
                        <?php foreach ($enquiriesList as $v): ?>
                            <div class="record-row">
                                <div class="record-head">
                                    <div>
                                        <strong><?= e($v['subject']) ?></strong>
                                        <span class="muted"> · From <?= e($v['full_name']) ?> (<?= e($v['email']) ?><?= !empty($v['phone']) ? ' · ' . e($v['phone']) : '' ?>)</span>
                                    </div>
                                    <span class="badge <?= e(pst_status_badge_class($v['status'])) ?>"><?= e(pst_status_label($v['status'])) ?></span>
                                </div>
                                <p style="margin-bottom:0.85rem;white-space:pre-line;"><?= e($v['message']) ?></p>
                                <p class="muted" style="font-size:0.8rem;margin-bottom:0.75rem;">Received: <?= e(pst_format_dt($v['created_at'])) ?></p>
                                <?= $formStart('enquiry', (int)$v['enquiry_id'], 'enquiries') ?>
                                    <div class="form-group">
                                        <label>Administrator Response Notes</label>
                                        <textarea name="notes" rows="2" required placeholder="Record your reply or follow-up action..."><?= e($v['admin_reply'] ?? '') ?></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm"><?= $v['status'] === 'resolved' ? 'Update Recorded Reply' : 'Record Reply &amp; Mark Resolved' ?></button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__.'/../layout/footer.php'; ?>
