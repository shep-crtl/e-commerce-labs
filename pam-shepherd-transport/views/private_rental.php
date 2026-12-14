<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of form field length attributes and escaping.
 * - Helper loop structure for rendering rental request inputs.
 *
 * Independently developed:
 * - Private bus rental quotation form and customer rental history view.
 * - Integration with RentalClass, RentalPaymentClass, and availability link.
 */

require_once __DIR__.'/../core/core.php';
require_once __DIR__.'/../classes/RentalClass.php';
require_once __DIR__.'/../classes/RentalPaymentClass.php';
$rp = new RentalPaymentClass();
$rows = (!is_logged_in() || is_admin()) ? [] : (new RentalClass())->history((int)$_SESSION['user_id']);
$attempts = (is_logged_in() && !is_admin()) ? $rp->attempts((int)$_SESSION['user_id']) : [];
include __DIR__.'/layout/header.php';
?>
<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Private 33-Seater Bus Hire</h1>
            <p>Submit your group itinerary for an administrator-reviewed quotation. Every hire includes a compulsory company driver and exclusive use of our 33-seater coach.</p>
        </div>
        <div class="action-row">
            <a class="btn btn-secondary" href="<?= BASE_URL ?>/views/availability.php">View Availability Calendar</a>
        </div>
    </div>
</section>

<div class="container section">
    <div class="two-col-layout">
        <div class="card">
            <div class="card-top">
                <h2>Request a Private Hire Quotation</h2>
            </div>

            <?php if (!is_logged_in()): ?>
                <div class="empty-state">
                    <h3 style="margin-bottom:0.4rem;">Sign In to Request a Quotation</h3>
                    <p style="margin-bottom:1rem;">Please sign in or register for a customer account to submit a private hire request and track administrator quotations.</p>
                    <div class="action-row" style="justify-content:center;">
                        <a class="btn btn-primary" href="<?= BASE_URL ?>/views/login.php">Sign In</a>
                        <a class="btn btn-secondary" href="<?= BASE_URL ?>/views/register.php">Create Customer Account</a>
                    </div>
                </div>
            <?php elseif (is_admin()): ?>
                <div class="alert alert-warning">
                    You are currently signed in as an administrator. Use a customer account to submit a rental request, or manage existing requests in the <a href="<?= BASE_URL ?>/views/admin/rentals.php" style="font-weight:700;text-decoration:underline;">Private Rental Management panel</a>.
                </div>
            <?php else: ?>
                <form method="post" action="<?= BASE_URL ?>/actions/request_rental.php">
                    <?= csrf_field() ?>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="orgName">Organisation / Group Name (optional)</label>
                            <input id="orgName" name="organization_name" type="text" maxlength="120" placeholder="e.g., St. Peter's Youth Fellowship">
                        </div>
                        <div class="form-group">
                            <label for="cName">Contact Full Name</label>
                            <input id="cName" name="contact_name" type="text" maxlength="100" required value="<?= e($_SESSION['user_name'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="cPhone">Contact Phone</label>
                            <input id="cPhone" name="contact_phone" type="tel" maxlength="20" required value="<?= e($_SESSION['user_contact'] ?? '') ?>" placeholder="054XXXXXXX">
                        </div>
                        <div class="form-group">
                            <label for="cEmail">Contact Email</label>
                            <input id="cEmail" name="contact_email" type="email" maxlength="100" required value="<?= e($_SESSION['user_email'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="pickupLoc">Pickup Location</label>
                            <input id="pickupLoc" name="pickup_location" type="text" maxlength="150" required placeholder="e.g., Ho Civic Centre">
                        </div>
                        <div class="form-group">
                            <label for="destLoc">Destination</label>
                            <input id="destLoc" name="destination" type="text" maxlength="150" required placeholder="e.g., Accra International Conference Centre">
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="startDt">Pickup Date &amp; Time (Ghana Time)</label>
                            <input id="startDt" type="datetime-local" name="start_datetime" required>
                        </div>
                        <div class="form-group">
                            <label for="endDt">Return Date &amp; Time (Ghana Time)</label>
                            <input id="endDt" type="datetime-local" name="end_datetime" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="purpose">Purpose &amp; Itinerary Details</label>
                        <textarea id="purpose" name="purpose" maxlength="2000" required rows="4" placeholder="Describe your group size (up to 33 passengers), stops, and any special timing requirements..."></textarea>
                    </div>

                    <div class="alert alert-warning" style="font-size:0.86rem;">
                        <strong>Compulsory Company Driver:</strong> A qualified PAM-SHEPHERD TRANSPORT driver is included with every private hire. Submitting this form does not reserve the bus until a quotation is issued.
                    </div>

                    <button class="btn btn-primary" type="submit">Submit Quotation Request</button>
                </form>
            <?php endif; ?>
        </div>

        <aside class="info-panel">
            <h3 style="margin-bottom:0.75rem;">How Quotations Work</h3>
            <ul class="feature-list">
                <li><strong>Single-Bus Check:</strong> Requested dates are checked against scheduled trips, confirmed charters, active quotations, and maintenance windows.</li>
                <li><strong>Administrator Review:</strong> Our operations team sets a transparent daily bus rate and driver fee based on distance, duration, and operating costs.</li>
                <li><strong>24-Hour Quote Hold:</strong> Once quoted, the bus is reserved for you for up to 24 hours (or until rental start, whichever comes first).</li>
                <li><strong>Verified Payment:</strong> Accept your quote and complete Paystack test payment via Mobile Money or card to receive a printable confirmation receipt.</li>
            </ul>
            <div style="margin-top:1.1rem;padding-top:0.9rem;border-top:1px solid var(--border);">
                <a class="btn btn-secondary btn-block" href="<?= BASE_URL ?>/views/availability.php">Check Open Dates First</a>
            </div>
        </aside>
    </div>

    <?php if (is_logged_in() && !is_admin()): ?>
        <div class="card" style="margin-top:1.5rem;">
            <div class="card-top">
                <h2>My Private Rental Requests</h2>
                <span class="muted tabular-nums" style="font-size:0.85rem;"><?= count($rows) ?> request<?= count($rows) === 1 ? '' : 's' ?></span>
            </div>

            <?php if (!$rows): ?>
                <div class="empty-state">You have not submitted any private bus hire requests yet.</div>
            <?php else: ?>
                <div class="record-list">
                <?php foreach ($rows as $r): ?>
                    <?php
                        $review = $rp->review((int)$r['rental_id'], (int)$_SESSION['user_id']);
                        $canPay = $r['rental_status'] === 'quoted_awaiting_payment'
                            && !$review
                            && strtotime($r['start_datetime']) > time()
                            && (!empty($r['quote_expires_at']) && strtotime($r['quote_expires_at']) > time());
                    ?>
                    <div class="record-row">
                        <div class="record-head">
                            <div>
                                <strong style="font-size:1rem;color:var(--navy);"><?= e($r['rental_ref']) ?></strong>
                                <?php if (!empty($r['organization_name'])): ?>
                                    <span class="muted"> · <?= e($r['organization_name']) ?></span>
                                <?php endif; ?>
                            </div>
                            <span class="badge <?= e(pst_status_badge_class($r['rental_status'])) ?>"><?= e(pst_status_label($r['rental_status'])) ?></span>
                        </div>

                        <div class="meta-grid">
                            <div class="meta-item">
                                <small>Route</small>
                                <strong><?= e($r['pickup_location']) ?> → <?= e($r['destination']) ?></strong>
                            </div>
                            <div class="meta-item">
                                <small>Pickup (Ghana Time)</small>
                                <strong><?= e(pst_format_dt($r['start_datetime'])) ?></strong>
                            </div>
                            <div class="meta-item">
                                <small>Return (Ghana Time)</small>
                                <strong><?= e(pst_format_dt($r['end_datetime'])) ?></strong>
                            </div>
                            <div class="meta-item">
                                <small>Duration &amp; Driver</small>
                                <strong><?= (int)$r['duration_days'] ?> day(s) · Company Driver Included</strong>
                            </div>
                        </div>

                        <?php if ($r['total_quoted_amount'] !== null): ?>
                            <div class="summary-strip">
                                <div class="meta-item">
                                    <small>Bus Hire Fee</small>
                                    <strong class="tabular-nums">GH₵ <?= number_format((float)$r['quoted_base_amount'], 2) ?></strong>
                                </div>
                                <div class="meta-item">
                                    <small>Driver Fee</small>
                                    <strong class="tabular-nums">GH₵ <?= number_format((float)$r['quoted_driver_fee'], 2) ?></strong>
                                </div>
                                <div class="meta-item">
                                    <small>Total Quotation</small>
                                    <strong class="tabular-nums" style="font-size:1.05rem;color:var(--navy);">GH₵ <?= number_format((float)$r['total_quoted_amount'], 2) ?></strong>
                                </div>
                                <?php if ($r['rental_status'] === 'quoted_awaiting_payment' && !empty($r['quote_expires_at'])): ?>
                                    <div class="meta-item">
                                        <small>Quotation Expires (Ghana Time)</small>
                                        <strong style="color:var(--gold-dark);"><?= e(pst_format_dt($r['quote_expires_at'])) ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($r['admin_notes'])): ?>
                            <p class="muted" style="margin-bottom:0.85rem;"><strong>Administrator Note:</strong> <?= e($r['admin_notes']) ?></p>
                        <?php endif; ?>

                        <?php if ($review): ?>
                            <div class="alert alert-warning" style="margin-bottom:0;">
                                Payment is currently under manual review (<?= e(pst_status_label($review['review_status'])) ?>). Do not pay again.
                            </div>
                        <?php elseif ($canPay): ?>
                            <form method="post" action="<?= BASE_URL ?>/actions/start_rental_payment.php" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="rental_id" value="<?= (int)$r['rental_id'] ?>">
                                <button class="btn btn-primary" type="submit">Accept Quotation &amp; Pay (GH₵ <?= number_format((float)$r['total_quoted_amount'], 2) ?>)</button>
                            </form>
                        <?php elseif (in_array($r['rental_status'], ['confirmed_paid', 'completed'], true)): ?>
                            <a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/views/rental_receipt.php?rental_id=<?= (int)$r['rental_id'] ?>">View Printable Rental Receipt</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($attempts)): ?>
            <div class="card">
                <div class="card-top">
                    <h3>Unverified Rental Payment Attempts</h3>
                    <span class="badge badge-gold">Action Required if Charged</span>
                </div>
                <p class="muted" style="margin-bottom:0.85rem;">If you completed a Paystack test payment and were not redirected back automatically, verify your reference below before initiating a new payment.</p>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr><th>Reference</th><th>Created</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attempts as $a): ?>
                                <tr>
                                    <td class="tabular-nums"><strong><?= e($a['reference']) ?></strong></td>
                                    <td><?= e(pst_format_dt($a['created_at'])) ?></td>
                                    <td><a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/actions/rental_payment_callback.php?reference=<?= e($a['reference']) ?>">Verify Payment</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php include __DIR__.'/layout/footer.php'; ?>
