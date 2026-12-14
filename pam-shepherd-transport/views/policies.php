<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of section formatting and layout includes.
 *
 * Independently developed:
 * - Service policies page structure covering ticketing, cancellations, and rentals.
 */

require_once __DIR__.'/../core/core.php';
include __DIR__.'/layout/header.php';
?>
<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Service Policies &amp; Terms</h1>
            <p>Academic demonstration platform. Proposed commercial policies require business owner approval prior to live operation.</p>
        </div>
        <div class="action-row">
            <a class="btn btn-secondary btn-sm" href="#privacy">Privacy</a>
            <a class="btn btn-secondary btn-sm" href="#terms">Terms</a>
            <a class="btn btn-secondary btn-sm" href="#cancellations">Cancellations &amp; Refunds</a>
        </div>
    </div>
</section>

<div class="container section" style="max-width:880px;">
    <div class="card" id="privacy">
        <div class="card-top">
            <h2>Privacy Notice</h2>
        </div>
        <p style="margin-bottom:0.75rem;">Account, contact, journey, and payment reference details are collected solely to manage transport reservations, issue quotations and receipts, and respond to customer enquiries.</p>
        <p>Card and Mobile Money checkout is processed securely through Paystack; this application stores verified transaction references and payment status rather than card numbers. Contact PAM-SHEPHERD TRANSPORT to request correction or account closure, noting that transaction records may be retained for reconciliation.</p>
    </div>

    <div class="card" id="terms">
        <div class="card-top">
            <h2>Terms of Service</h2>
        </div>
        <ul class="feature-list">
            <li><strong>Single-Bus Operations:</strong> All private hires and scheduled departures share one 33-seater coach. Scheduled trips block private hire availability on affected calendar days.</li>
            <li><strong>Passenger Seat Holds:</strong> Customers may reserve between 1 and 6 seats per booking. Temporary holds expire automatically after 10 minutes if payment is not verified.</li>
            <li><strong>Private Bus Hire:</strong> Every private hire includes a compulsory company driver and is subject to administrator review and quotation approval.</li>
            <li><strong>Quotation Expiry:</strong> Approved unpaid quotations reserve the bus for up to 24 hours or until the scheduled rental start time, whichever comes first.</li>
            <li><strong>Demonstration Notice:</strong> Payments processed in this academic demonstration use Paystack test mode and do not purchase binding commercial transport.</li>
        </ul>
    </div>

    <div class="card" id="cancellations">
        <div class="card-top">
            <h2>Proposed Cancellation &amp; Refund Policy</h2>
            <span class="muted" style="font-size:0.82rem;">Subject to owner approval</span>
        </div>
        <ul class="feature-list">
            <li><strong>Passenger Tickets:</strong> Cancellations before the travel date qualify for a full refund; cancellations on the travel date are non-refundable.</li>
            <li><strong>Private Bus Hire:</strong> Cancellations at least 7 calendar days before departure qualify for a full refund; later cancellations before the start date qualify for a 50% refund; cancellations on the start date are non-refundable.</li>
            <li><strong>Company Cancellations:</strong> Trips cancelled by the company qualify for a full refund if no suitable alternative is accepted.</li>
            <li><strong>Payment Reviews:</strong> Late or mismatched verified payments are recorded for administrator review rather than silently confirming unavailable seats. Automated refunds are not implemented; please contact <a href="<?= BASE_URL ?>/views/contact.php">customer support</a> for assistance.</li>
        </ul>
    </div>
</div>
<?php include __DIR__.'/layout/footer.php'; ?>