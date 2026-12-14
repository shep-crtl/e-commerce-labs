<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of schedule ID validation and table escaping.
 *
 * Independently developed:
 * - Printable departure passenger manifest view for administrators.
 * - Integration with AdminOperations schedule and booking queries.
 */

require_once __DIR__.'/../../core/core.php';
require_admin();
require_once __DIR__.'/../../classes/AdminOperations.php';
$db = new AdminOperations();
$id = (int)($_GET['id'] ?? 0);
$tripRows = $id > 0 ? $db->rows('SELECT s.*, r.origin, r.destination, r.estimated_duration FROM pst_schedules s JOIN pst_routes r USING(route_id) WHERE s.schedule_id = ? LIMIT 1', 'i', $id) : [];
$trip = $tripRows[0] ?? null;
if (!$trip) {
    set_flash('error', 'Scheduled trip not found.');
    header('Location: ' . BASE_URL . '/views/admin/index.php?section=schedules');
    exit;
}
$rows = $db->rows("SELECT b.booking_ref, b.passenger_name, b.passenger_phone, bs.seat_number, c.class_name FROM pst_bookings b JOIN pst_booking_seats bs USING(booking_id) JOIN pst_ticket_classes c USING(class_id) WHERE b.schedule_id=? AND b.status='confirmed' AND bs.seat_status='confirmed' ORDER BY bs.seat_number ASC", 'i', $id);
include __DIR__.'/../layout/header.php';
?>
<div class="container section">
    <div class="no-print action-row" style="max-width:860px;margin:0 auto 1rem;justify-content:space-between;">
        <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/admin/index.php?section=schedules">← Back to Trip Schedules</a>
        <button class="btn btn-primary btn-sm" type="button" onclick="window.print()">Print Passenger Manifest</button>
    </div>

    <div class="print-receipt" style="max-width:860px;">
        <div class="doc-header">
            <div>
                <img src="<?= BASE_URL ?>/images/company-logo.jpeg" alt="PAM-SHEPHERD TRANSPORT">
                <p class="muted" style="font-size:0.82rem;margin-top:0.35rem;">Driver &amp; Operations Passenger Manifest · 33-Seater Coach</p>
            </div>
            <div class="doc-ref-box">
                <span class="badge <?= e(pst_status_badge_class($trip['status'])) ?>" style="margin-bottom:0.35rem;"><?= e(pst_status_label($trip['status'])) ?></span>
                <small>Trip #<?= (int)$trip['schedule_id'] ?></small>
                <strong><?= count($rows) ?> / 33 Confirmed Seats</strong>
            </div>
        </div>

        <h2 style="margin-bottom:1rem;font-size:1.3rem;"><?= e($trip['origin']) ?> → <?= e($trip['destination']) ?></h2>

        <div class="meta-grid">
            <div class="meta-item"><small>Departure (Ghana Time)</small><strong><?= e(pst_format_dt($trip['departure_datetime'])) ?></strong></div>
            <div class="meta-item"><small>Estimated Arrival</small><strong><?= e(pst_format_dt($trip['estimated_arrival_datetime'])) ?></strong></div>
            <div class="meta-item"><small>Estimated Duration</small><strong><?= e($trip['estimated_duration'] ?: '—') ?></strong></div>
            <div class="meta-item"><small>Generated On</small><strong><?= e(date('D, M j, Y · g:i A')) ?></strong></div>
        </div>

        <?php if (!$rows): ?>
            <div class="empty-state">No confirmed passengers have been booked for this departure yet.</div>
        <?php else: ?>
            <div class="table-responsive" style="margin-top:1rem;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Seat #</th>
                            <th>Cabin Class</th>
                            <th>Booking Reference</th>
                            <th>Passenger Name</th>
                            <th>Phone</th>
                            <th style="text-align:center;">Boarded</th>
                        </tr>
                    </thead>
                    <tbody class="tabular-nums">
                        <?php foreach ($rows as $r): ?>
                            <tr>
                                <td><strong>Seat <?= (int)$r['seat_number'] ?></strong></td>
                                <td><?= e($r['class_name']) ?></td>
                                <td><?= e($r['booking_ref']) ?></td>
                                <td><strong><?= e($r['passenger_name']) ?></strong></td>
                                <td><?= e($r['passenger_phone']) ?></td>
                                <td style="text-align:center;">☐</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="doc-footnote">
            <p>PAM-SHEPHERD TRANSPORT · Ho, Volta Region, Ghana · Only confirmed, payment-verified seats appear on this manifest.</p>
        </div>
    </div>
</div>
<?php include __DIR__.'/../layout/footer.php'; ?>
