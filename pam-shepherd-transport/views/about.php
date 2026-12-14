<?php
/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * - Code review of layout include paths and HTML structure.
 *
 * Independently developed:
 * - Company background content, Ghanaian business profile, and page layout.
 */

require_once __DIR__.'/../core/core.php';
include __DIR__.'/layout/header.php';
?>
<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>About PAM-SHEPHERD TRANSPORT</h1>
            <p>A family-owned Ghanaian passenger transport business based in Ho, Volta Region.</p>
        </div>
        <div class="action-row">
            <a class="btn btn-primary" href="<?= BASE_URL ?>/views/private_rental.php">Request Private Hire</a>
            <a class="btn btn-secondary" href="<?= BASE_URL ?>/views/contact.php">Contact Us</a>
        </div>
    </div>
</section>

<div class="container section">
    <div class="two-col-layout">
        <div class="card">
            <div class="card-top">
                <h2>Who We Are</h2>
                <span class="muted" style="font-size:0.84rem;">Incorporated 17 July 2026</span>
            </div>
            <p style="margin-bottom:1rem;">PAM-SHEPHERD TRANSPORT is a family-owned Ghanaian transportation company based in Ho, in the Volta Region. Our existing operation centres on hiring out a dedicated 33-seater bus for families, schools, churches, businesses, and organised groups across Ghana.</p>
            <p style="margin-bottom:1rem;">Every private bus hire includes a compulsory company driver to protect passenger safety and vehicle reliability. Because we operate a single 33-seater coach, all private hire quotations, confirmed charters, maintenance windows, and proposed scheduled departures are coordinated through one shared availability calendar.</p>
            <p>Alongside private bus hire, this platform demonstrates a proposed scheduled passenger service connecting Ho, Accra, and Aflao—allowing travellers to view upcoming departures, choose individual seats across VIP, Executive, and Standard cabins, pay via Paystack, and retain printable travel records.</p>
        </div>

        <aside class="info-panel">
            <h3 style="margin-bottom:0.85rem;">Business Details</h3>
            <div class="meta-grid" style="grid-template-columns:1fr;">
                <div class="meta-item">
                    <small>Location</small>
                    <strong>Ho, Volta Region, Ghana · P.O. Box HP 249</strong>
                </div>
                <div class="meta-item">
                    <small>Fleet</small>
                    <strong>1 Dedicated 33-Seater Coach (VIP, Executive &amp; Standard)</strong>
                </div>
                <div class="meta-item">
                    <small>Primary Service</small>
                    <strong>Private Bus Hire with Compulsory Company Driver</strong>
                </div>
                <div class="meta-item">
                    <small>Proposed Service</small>
                    <strong>Scheduled Intercity Trips (Ho ↔ Accra, Ho ↔ Aflao)</strong>
                </div>
                <div class="meta-item">
                    <small>Telephone</small>
                    <strong><a href="tel:+233542198325">054 219 8325</a> / <a href="tel:+233208166346">020 816 6346</a></strong>
                </div>
                <div class="meta-item">
                    <small>Email</small>
                    <strong><a href="mailto:padiko@ecggh.com">padiko@ecggh.com</a></strong>
                </div>
            </div>
            <p class="muted" style="font-size:0.82rem;border-top:1px solid var(--border);padding-top:0.75rem;margin-top:0.5rem;">Academic demonstration platform. Proposed scheduled fares and policies are subject to owner approval prior to commercial operation.</p>
        </aside>
    </div>
</div>
<?php include __DIR__.'/layout/footer.php';?>
