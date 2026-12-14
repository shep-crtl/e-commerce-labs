<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of ownership authorization check before rendering receipt.
 *
 * Independently developed:
 * - Printable private rental payment confirmation receipt layout.
 * - Integration with RentalPaymentClass data retrieval.
 */

require_once __DIR__.'/../core/core.php';
require_login();
require_once __DIR__.'/../classes/RentalPaymentClass.php';
$r=(new RentalPaymentClass())->receipt((int)($_GET['rental_id']??0),(int)$_SESSION['user_id']);
if(!$r){http_response_code(404);exit('Receipt unavailable.');}
include __DIR__.'/layout/header.php';
?>
<div class="container section">
    <div class="no-print action-row" style="max-width:760px;margin:0 auto 1rem;justify-content:space-between;">
        <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/private_rental.php">← Back to Private Rentals</a>
        <button class="btn btn-primary btn-sm" type="button" onclick="window.print()">Print / Save Receipt as PDF</button>
    </div>

    <div class="print-receipt">
        <div class="doc-header">
            <div>
                <img src="<?= BASE_URL ?>/images/company-logo.jpeg" alt="PAM-SHEPHERD TRANSPORT">
                <p class="muted" style="font-size:0.82rem;margin-top:0.35rem;">Ho, Volta Region, Ghana · P.O. Box HP 249 · 054 219 8325 / 020 816 6346</p>
            </div>
            <div class="doc-ref-box">
                <span class="badge badge-success" style="margin-bottom:0.4rem;"><?= e(pst_status_label($r['rental_status'])) ?></span>
                <small>Private Rental Reference</small>
                <strong><?= e($r['rental_ref']) ?></strong>
            </div>
        </div>

        <h2 style="margin-bottom:1rem;font-size:1.3rem;">Private 33-Seater Bus Hire Receipt</h2>

        <div class="meta-grid">
            <div class="meta-item">
                <small>Hirer / Contact</small>
                <strong><?= e($r['contact_name']) ?><?= !empty($r['organization_name']) ? ' (' . e($r['organization_name']) . ')' : '' ?></strong>
            </div>
            <div class="meta-item">
                <small>Contact Details</small>
                <strong><?= e($r['contact_phone']) ?> · <?= e($r['contact_email']) ?></strong>
            </div>
            <div class="meta-item">
                <small>Pickup Location</small>
                <strong><?= e($r['pickup_location']) ?></strong>
            </div>
            <div class="meta-item">
                <small>Destination</small>
                <strong><?= e($r['destination']) ?></strong>
            </div>
            <div class="meta-item">
                <small>Pickup Date &amp; Time</small>
                <strong><?= e(pst_format_dt($r['start_datetime'])) ?></strong>
            </div>
            <div class="meta-item">
                <small>Return Date &amp; Time</small>
                <strong><?= e(pst_format_dt($r['end_datetime'])) ?></strong>
            </div>
            <div class="meta-item">
                <small>Duration</small>
                <strong><?= (int)$r['duration_days'] ?> day(s)</strong>
            </div>
            <div class="meta-item">
                <small>Driver Provision</small>
                <strong>Compulsory Company Driver Included</strong>
            </div>
        </div>

        <div class="table-responsive" style="margin:1rem 0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Charge Item</th>
                        <th style="text-align:right;">Amount (GHS)</th>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    <tr>
                        <td>33-Seater Bus Private Hire (<?= (int)$r['duration_days'] ?> day<?= (int)$r['duration_days'] === 1 ? '' : 's' ?>)</td>
                        <td style="text-align:right;">GH₵ <?= number_format((float)$r['quoted_base_amount'], 2) ?></td>
                    </tr>
                    <tr>
                        <td>Compulsory Company Driver Allowance</td>
                        <td style="text-align:right;">GH₵ <?= number_format((float)$r['quoted_driver_fee'], 2) ?></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="doc-total-box tabular-nums">
            <div>
                <small class="muted" style="display:block;font-size:0.78rem;text-transform:uppercase;">Verified Paystack Payment</small>
                <span style="font-size:0.86rem;">Ref: <strong><?= e($r['paystack_reference']) ?></strong> · <?= e(pst_status_label((string)($r['channel'] ?? 'online'))) ?> · <?= e(pst_format_dt($r['verified_at'])) ?></span>
            </div>
            <strong>GHS <?= number_format((float)$r['amount'], 2) ?></strong>
        </div>

        <?php if (!empty($r['admin_notes'])): ?>
            <p class="muted" style="font-size:0.88rem;"><strong>Operations Notes:</strong> <?= e($r['admin_notes']) ?></p>
        <?php endif; ?>

        <div class="doc-footnote">
            <p><strong>Academic Demonstration Notice:</strong> This confirmed receipt was issued in an academic demonstration using Paystack test-mode checkout and does not constitute a commercial transport contract.</p>
        </div>
    </div>
</div>
<?php include __DIR__.'/layout/footer.php';?>
