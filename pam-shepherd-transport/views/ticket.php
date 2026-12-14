<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of confirmed booking and payment verification guards.
 *
 * Independently developed:
 * - Printable confirmed passenger e-ticket layout and trip summary.
 * - Integration with BookingController and PaymentClass.
 */

require_once __DIR__.'/../core/core.php';
require_once __DIR__.'/../controllers/BookingController.php';
require_once __DIR__.'/../classes/PaymentClass.php';
require_login(); $id=(int)($_GET['booking_id']??0); $uid=(int)$_SESSION['user_id'];
$b=get_customer_booking_ctr($id,$uid); $pay=(new PaymentClass())->paid($id,$uid);
if(!$b||$b['status']!=='confirmed'||!$pay){http_response_code(403);exit('Confirmed ticket not available.');}
include __DIR__.'/layout/header.php';
?>
<div class="container section">
    <div class="no-print action-row" style="max-width:760px;margin:0 auto 1rem;justify-content:space-between;">
        <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/account/my_account.php">← Back to My Account</a>
        <button class="btn btn-primary btn-sm" type="button" onclick="window.print()">Print / Save E-Ticket as PDF</button>
    </div>

    <div class="print-receipt">
        <div class="doc-header">
            <div>
                <img src="<?= BASE_URL ?>/images/company-logo.jpeg" alt="PAM-SHEPHERD TRANSPORT">
                <p class="muted" style="font-size:0.82rem;margin-top:0.35rem;">Ho, Volta Region, Ghana · P.O. Box HP 249 · 054 219 8325 / 020 816 6346</p>
            </div>
            <div class="doc-ref-box">
                <span class="badge badge-success" style="margin-bottom:0.4rem;">Confirmed E-Ticket</span>
                <small>Booking Reference</small>
                <strong><?= e($b['booking_ref']) ?></strong>
            </div>
        </div>

        <h2 style="margin-bottom:1rem;font-size:1.3rem;"><?= e($b['origin']) ?> → <?= e($b['destination']) ?></h2>

        <div class="meta-grid">
            <div class="meta-item">
                <small>Departure (Ghana Time)</small>
                <strong><?= e(pst_format_dt($b['departure_datetime'])) ?></strong>
            </div>
            <div class="meta-item">
                <small>Estimated Arrival</small>
                <strong><?= e(pst_format_dt($b['estimated_arrival_datetime'])) ?></strong>
            </div>
            <div class="meta-item">
                <small>Lead Passenger</small>
                <strong><?= e($b['passenger_name']) ?></strong>
            </div>
            <div class="meta-item">
                <small>Passenger Contact</small>
                <strong><?= e($b['passenger_phone']) ?> · <?= e($b['passenger_email']) ?></strong>
            </div>
        </div>

        <div class="table-responsive" style="margin:1rem 0;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Seat #</th>
                        <th>Position</th>
                        <th>Cabin Class</th>
                        <th style="text-align:right;">Fare (GHS)</th>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    <?php foreach($b['seats'] as $s): ?>
                        <tr>
                            <td><strong>Seat <?= (int)$s['seat_number'] ?></strong></td>
                            <td><?= e(ucwords(str_replace('_',' ',$s['seat_position']))) ?></td>
                            <td><?= e($s['class_name']) ?></td>
                            <td style="text-align:right;">GH₵ <?= number_format((float)$s['seat_price'],2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="doc-total-box tabular-nums">
            <div>
                <small class="muted" style="display:block;font-size:0.78rem;text-transform:uppercase;">Verified Paystack Payment</small>
                <span style="font-size:0.86rem;">Ref: <strong><?= e($pay['paystack_reference']) ?></strong> · <?= e(pst_status_label((string)($pay['channel'] ?? 'online'))) ?> · <?= e(pst_format_dt($pay['verified_at'])) ?></span>
            </div>
            <strong><?= e($pay['currency']) ?> <?= number_format((float)$pay['amount'],2) ?></strong>
        </div>

        <div class="doc-footnote">
            <p><strong>Boarding Guidance:</strong> Please arrive at the boarding point at least 20 minutes before departure with this e-ticket reference and valid contact details.</p>
            <?php if(!empty($b['is_demo'])): ?>
                <p style="margin-top:0.4rem;"><strong>Academic Demonstration Notice:</strong> This is a demonstration passenger ticket processed using Paystack test mode and does not represent a commercial transport booking.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include __DIR__.'/layout/footer.php'; ?>
