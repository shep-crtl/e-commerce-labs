<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of conditional status action rendering and escaping.
 *
 * Independently developed:
 * - Administrator private rental management and quotation review interface.
 * - Integration with RentalClass listing and decision actions.
 */

require_once __DIR__.'/../../core/core.php';
require_admin();
require_once __DIR__.'/../../classes/RentalClass.php';
$allRows = (new RentalClass())->adminList();

$filter = (isset($_GET['status']) && is_string($_GET['status']) && in_array($_GET['status'], ['all','pending_review','quoted_awaiting_payment','confirmed_paid','completed','closed'], true))
    ? $_GET['status']
    : 'all';

$counts = ['all' => count($allRows), 'pending_review' => 0, 'quoted_awaiting_payment' => 0, 'confirmed_paid' => 0, 'completed' => 0, 'closed' => 0];
$rows = [];
foreach ($allRows as $item) {
    $st = $item['rental_status'];
    if (isset($counts[$st])) {
        $counts[$st]++;
    } else {
        $counts['closed']++;
    }
    if (
        $filter === 'all' ||
        $filter === $st ||
        ($filter === 'closed' && in_array($st, ['rejected', 'cancelled', 'quote_expired'], true))
    ) {
        $rows[] = $item;
    }
}

include __DIR__.'/../layout/header.php';
?>
<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Private Bus Hire &amp; Quotation Management</h1>
            <p>Review incoming rental requests against the single-bus ledger, issue 24-hour quotations, cancel unpaid quotes, and mark delivered hires as completed.</p>
        </div>
        <div class="action-row">
            <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/availability.php">Bus Availability</a>
            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/views/admin/index.php">← Operations Overview</a>
        </div>
    </div>
</section>

<div class="container">
    <div class="admin-shell">
        <aside class="admin-sidebar" aria-label="Operations Navigation">
            <div class="admin-sidebar-title">Dashboard</div>
            <nav class="admin-nav-list">
                <a class="admin-nav-link" href="<?= BASE_URL ?>/views/admin/index.php?section=overview"><span>Overview</span></a>
                <a class="admin-nav-link" href="<?= BASE_URL ?>/views/admin/index.php?section=availability"><span>Availability &amp; Maintenance</span></a>
                <div class="admin-nav-divider"></div>
                <div class="admin-sidebar-title">Passenger Operations</div>
                <a class="admin-nav-link" href="<?= BASE_URL ?>/views/admin/index.php?section=routes"><span>Routes</span></a>
                <a class="admin-nav-link" href="<?= BASE_URL ?>/views/admin/index.php?section=fares"><span>Ticket Classes &amp; Fares</span></a>
                <a class="admin-nav-link" href="<?= BASE_URL ?>/views/admin/index.php?section=schedules"><span>Trip Schedules</span></a>
                <a class="admin-nav-link" href="<?= BASE_URL ?>/views/admin/index.php?section=bookings"><span>Passenger Bookings</span></a>
                <div class="admin-nav-divider"></div>
                <div class="admin-sidebar-title">Private Charter &amp; Finance</div>
                <a class="admin-nav-link is-active" href="<?= BASE_URL ?>/views/admin/rentals.php"><span>Private Rentals</span><span class="nav-count"><?= $counts['all'] ?></span></a>
                <a class="admin-nav-link" href="<?= BASE_URL ?>/views/admin/index.php?section=payments"><span>Payments</span></a>
                <a class="admin-nav-link" href="<?= BASE_URL ?>/views/admin/index.php?section=reviews"><span>Payment Reviews</span></a>
                <a class="admin-nav-link" href="<?= BASE_URL ?>/views/admin/index.php?section=enquiries"><span>Enquiries</span></a>
            </nav>
        </aside>

        <div class="admin-content">
            <div class="filter-tabs" role="tablist" aria-label="Filter private rentals by status">
                <a class="filter-tab<?= $filter === 'all' ? ' is-active' : '' ?>" href="?status=all">All (<?= $counts['all'] ?>)</a>
                <a class="filter-tab<?= $filter === 'pending_review' ? ' is-active' : '' ?>" href="?status=pending_review">Pending Review (<?= $counts['pending_review'] ?>)</a>
                <a class="filter-tab<?= $filter === 'quoted_awaiting_payment' ? ' is-active' : '' ?>" href="?status=quoted_awaiting_payment">Quoted (<?= $counts['quoted_awaiting_payment'] ?>)</a>
                <a class="filter-tab<?= $filter === 'confirmed_paid' ? ' is-active' : '' ?>" href="?status=confirmed_paid">Confirmed &amp; Paid (<?= $counts['confirmed_paid'] ?>)</a>
                <a class="filter-tab<?= $filter === 'completed' ? ' is-active' : '' ?>" href="?status=completed">Completed (<?= $counts['completed'] ?>)</a>
                <a class="filter-tab<?= $filter === 'closed' ? ' is-active' : '' ?>" href="?status=closed">Expired / Closed (<?= $counts['closed'] ?>)</a>
            </div>

            <?php if (!$rows): ?>
                <div class="empty-state">No private rental requests match the selected filter.</div>
            <?php else: ?>
                <?php foreach ($rows as $r): ?>
                    <div class="record-card">
                        <div class="record-head">
                            <div>
                                <strong style="font-size:1.05rem;color:var(--navy);"><?= e($r['rental_ref']) ?></strong>
                                <?php if (!empty($r['organization_name'])): ?>
                                    <span class="muted"> · <?= e($r['organization_name']) ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="badge <?= e(pst_status_badge_class($r['rental_status'])) ?>"><?= e(pst_status_label($r['rental_status'])) ?></span>
                        </div>

                        <div class="meta-grid">
                            <div class="meta-item"><small>Hirer Contact</small><strong><?= e($r['contact_name']) ?></strong><span class="form-hint"><?= e($r['contact_phone']) ?> · <?= e($r['contact_email']) ?></span></div>
                            <div class="meta-item"><small>Itinerary</small><strong><?= e($r['pickup_location']) ?> → <?= e($r['destination']) ?></strong></div>
                            <div class="meta-item"><small>Pickup (Ghana Time)</small><strong><?= e(pst_format_dt($r['start_datetime'])) ?></strong></div>
                            <div class="meta-item"><small>Return (Ghana Time)</small><strong><?= e(pst_format_dt($r['end_datetime'])) ?></strong><span class="form-hint"><?= (int)$r['duration_days'] ?> day(s) · Compulsory Company Driver</span></div>
                        </div>

                        <p style="margin-bottom:0.85rem;font-size:0.9rem;"><strong>Purpose &amp; Notes:</strong> <?= e($r['purpose']) ?></p>

                        <?php if ($r['total_quoted_amount'] !== null): ?>
                            <div class="summary-strip">
                                <div class="meta-item"><small>Bus Hire Fee</small><strong class="tabular-nums">GH₵ <?= number_format((float)$r['quoted_base_amount'], 2) ?></strong></div>
                                <div class="meta-item"><small>Driver Allowance</small><strong class="tabular-nums">GH₵ <?= number_format((float)$r['quoted_driver_fee'], 2) ?></strong></div>
                                <div class="meta-item"><small>Total Quotation</small><strong class="tabular-nums" style="color:var(--navy);font-size:1.04rem;">GH₵ <?= number_format((float)$r['total_quoted_amount'], 2) ?></strong></div>
                                <?php if ($r['rental_status'] === 'quoted_awaiting_payment' && !empty($r['quote_expires_at'])): ?>
                                    <div class="meta-item"><small>Quotation Expires</small><strong style="color:var(--gold-dark);"><?= e(pst_format_dt($r['quote_expires_at'])) ?></strong></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($r['admin_notes'])): ?>
                            <p class="muted" style="margin-bottom:0.9rem;font-size:0.88rem;"><strong>Customer-Visible Message:</strong> <?= e($r['admin_notes']) ?></p>
                        <?php endif; ?>

                        <?php if (in_array($r['rental_status'], ['pending_review', 'quoted_awaiting_payment', 'confirmed_paid'], true)): ?>
                            <form method="post" action="<?= BASE_URL ?>/actions/admin_rental_action.php" class="admin-decision-box">
                                <?= csrf_field() ?>
                                <input type="hidden" name="rental_id" value="<?= (int)$r['rental_id'] ?>">
                                <input type="hidden" name="filter" value="<?= e($filter) ?>">

                                <?php if ($r['rental_status'] === 'pending_review'): ?>
                                    <div class="form-grid-2">
                                        <div class="form-group">
                                            <label>Daily Bus Rate (GHS × <?= (int)$r['duration_days'] ?> day<?= (int)$r['duration_days'] === 1 ? '' : 's' ?>)</label>
                                            <input name="daily_rate" type="number" min="0.01" step="0.01" placeholder="e.g., 1500.00">
                                        </div>
                                        <div class="form-group">
                                            <label>Daily Driver Fee (GHS × <?= (int)$r['duration_days'] ?> day<?= (int)$r['duration_days'] === 1 ? '' : 's' ?>)</label>
                                            <input name="driver_rate" type="number" min="0" step="0.01" value="0" <?= !$r['driver_required'] ? 'readonly' : '' ?>>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label>Message to Customer (required for rejection)</label>
                                        <textarea name="admin_notes" maxlength="2000" rows="2" placeholder="Optional quote terms, or reason if rejecting..."></textarea>
                                    </div>
                                    <div class="action-row">
                                        <button class="btn btn-primary btn-sm" type="submit" name="decision" value="quote">Issue Quotation &amp; Reserve Bus (24h)</button>
                                        <button class="btn btn-danger btn-sm" type="submit" name="decision" value="reject" formnovalidate>Reject Request</button>
                                    </div>
                                <?php elseif ($r['rental_status'] === 'quoted_awaiting_payment'): ?>
                                    <div class="form-group">
                                        <label>Cancellation Reason (required)</label>
                                        <textarea name="admin_notes" maxlength="2000" rows="2" required placeholder="Explain why this unpaid quotation is being cancelled..."></textarea>
                                    </div>
                                    <button class="btn btn-danger btn-sm" type="submit" name="decision" value="cancel">Cancel Unpaid Quotation &amp; Release Bus</button>
                                <?php elseif ($r['rental_status'] === 'confirmed_paid'): ?>
                                    <div class="form-group">
                                        <label>Completion Notes (optional)</label>
                                        <textarea name="admin_notes" maxlength="2000" rows="2" placeholder="Optional service completion note (leave blank to retain existing note)..."></textarea>
                                    </div>
                                    <button class="btn btn-success btn-sm" type="submit" name="decision" value="complete">Mark Rental as Completed</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__.'/../layout/footer.php'; ?>
