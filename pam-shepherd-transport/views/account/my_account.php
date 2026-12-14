<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of output escaping on booking and payment attempt lists.
 *
 * Independently developed:
 * - Customer dashboard displaying active/past bookings and payment statuses.
 * - Expired hold cleanup trigger and ticket/checkout action links.
 */

require_once __DIR__.'/../../core/core.php';
require_once __DIR__.'/../../controllers/CustomerController.php';
require_once __DIR__.'/../../classes/BookingClass.php';
require_once __DIR__.'/../../classes/PaymentClass.php';
require_once __DIR__.'/../../classes/RentalClass.php';
require_login();
(new BookingClass())->releaseExpiredHolds();
$p = new PaymentClass();
$uid = (int)$_SESSION['user_id'];
$profile = get_user_profile_ctr($uid);
$rows = $p->history($uid);
$attempts = $p->attempts($uid);
$rentals = is_admin() ? [] : (new RentalClass())->history($uid);
include __DIR__.'/../layout/header.php';
?>
<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Welcome, <?= e($_SESSION['user_name']) ?></h1>
            <p>Manage your passenger seat reservations, private bus hire requests, electronic tickets, and payment receipts.</p>
        </div>
        <div class="action-row">
            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/views/private_rental.php">Request Private Hire</a>
            <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/book_ticket.php">Book Passenger Seat</a>
        </div>
    </div>
</section>

<div class="container section">
    <?php if ($profile): ?>
        <div class="card">
            <div class="card-top">
                <h2>Account Details</h2>
                <span class="badge badge-navy"><?= (int)$profile['user_role'] === 1 ? 'Administrator' : 'Customer' ?></span>
            </div>
            <div class="meta-grid" style="margin-bottom:0;">
                <div class="meta-item"><small>Full Name</small><strong><?= e($profile['customer_name']) ?></strong></div>
                <div class="meta-item"><small>Email</small><strong><?= e($profile['customer_email']) ?></strong></div>
                <div class="meta-item"><small>Phone</small><strong><?= e($profile['customer_contact']) ?></strong></div>
                <div class="meta-item"><small>Location</small><strong><?= e($profile['customer_city'] . ', ' . $profile['customer_country']) ?></strong></div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-top">
            <h2>My Passenger Bookings</h2>
            <span class="muted tabular-nums" style="font-size:0.84rem;"><?= count($rows) ?> booking<?= count($rows) === 1 ? '' : 's' ?></span>
        </div>
        <?php if (!$rows): ?>
            <div class="empty-state">
                <p style="margin-bottom:0.85rem;">You have not booked any scheduled passenger trips yet.</p>
                <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/views/book_ticket.php">Browse Scheduled Departures</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Route &amp; Departure</th>
                            <th>Seat(s)</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody class="tabular-nums">
                        <?php foreach ($rows as $b): ?>
                            <tr>
                                <td><strong><?= e($b['booking_ref']) ?></strong></td>
                                <td>
                                    <strong><?= e($b['origin']) ?> → <?= e($b['destination']) ?></strong><br>
                                    <span class="muted" style="font-size:0.82rem;"><?= e(pst_format_dt($b['departure_datetime'])) ?></span>
                                </td>
                                <td><?= e($b['seat_list'] ?: '—') ?></td>
                                <td>GH₵ <?= number_format((float)$b['total_amount'], 2) ?></td>
                                <td>
                                    <span class="badge <?= e(pst_status_badge_class($b['status'])) ?>"><?= e(pst_status_label($b['status'])) ?></span>
                                    <?php if (!empty($b['review_status'])): ?>
                                        <br><span class="badge badge-gold" style="margin-top:0.25rem;">Review: <?= e(pst_status_label($b['review_status'])) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-row">
                                        <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/booking_summary.php?booking_id=<?= (int)$b['booking_id'] ?>"><?= $b['status'] === 'pending_payment' ? 'Resume / Pay' : 'Summary' ?></a>
                                        <?php if ($b['status'] === 'confirmed'): ?>
                                            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/views/ticket.php?booking_id=<?= (int)$b['booking_id'] ?>">E-Ticket</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!is_admin()): ?>
        <div class="card">
            <div class="card-top">
                <h2>My Private Bus Hire Requests</h2>
                <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/private_rental.php">Manage / New Request</a>
            </div>
            <?php if (!$rentals): ?>
                <div class="empty-state">
                    <p style="margin-bottom:0.85rem;">No private bus hire requests submitted yet.</p>
                    <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/views/private_rental.php">Request a Private Hire Quote</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Itinerary</th>
                                <th>Dates</th>
                                <th>Quoted Total</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody class="tabular-nums">
                            <?php foreach ($rentals as $r): ?>
                                <tr>
                                    <td><strong><?= e($r['rental_ref']) ?></strong></td>
                                    <td><?= e($r['pickup_location']) ?> → <?= e($r['destination']) ?></td>
                                    <td><?= e(pst_format_dt($r['start_datetime'])) ?> (<?= (int)$r['duration_days'] ?>d)</td>
                                    <td><?= $r['total_quoted_amount'] !== null ? 'GH₵ ' . number_format((float)$r['total_quoted_amount'], 2) : 'Pending quote' ?></td>
                                    <td><span class="badge <?= e(pst_status_badge_class($r['rental_status'])) ?>"><?= e(pst_status_label($r['rental_status'])) ?></span></td>
                                    <td>
                                        <?php if (in_array($r['rental_status'], ['confirmed_paid', 'completed'], true)): ?>
                                            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/views/rental_receipt.php?rental_id=<?= (int)$r['rental_id'] ?>">Receipt</a>
                                        <?php else: ?>
                                            <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/private_rental.php">View Details</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($attempts)): ?>
        <div class="card">
            <div class="card-top">
                <h3>Unverified Ticket Payment Attempts</h3>
                <span class="badge badge-gold">Verify Before Retrying</span>
            </div>
            <p class="muted" style="margin-bottom:0.85rem;">If you were charged during checkout, verify your payment reference below before initiating a new payment.</p>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Booking</th><th>Reference</th><th>Created</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($attempts as $a): ?>
                            <tr>
                                <td>#<?= (int)$a['booking_id'] ?></td>
                                <td class="tabular-nums"><strong><?= e($a['reference']) ?></strong></td>
                                <td><?= e(pst_format_dt($a['created_at'] ?? null)) ?></td>
                                <td><a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/actions/payment_callback.php?reference=<?= e($a['reference']) ?>">Verify Payment</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__.'/../layout/footer.php'; ?>
