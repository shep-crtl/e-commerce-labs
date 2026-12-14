<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of semantic section structure and responsive grid classes.
 *
 * Independently developed:
 * - Landing page hero section, service highlights, and call-to-action flows.
 * - Brand messaging for private bus hire and scheduled travel.
 */

require_once __DIR__.'/../core/core.php';
include __DIR__.'/layout/header.php';
?>
<section class="editorial-hero">
    <div class="container editorial-hero-grid">
        <div>
            <h1>Private 33-seater bus hire across Ghana.</h1>
            <p class="hero-lead">Charter our dedicated coach from Ho, Volta Region with a compulsory company driver for families, schools, churches, and corporate travel—or book an individual seat on our proposed intercity departures.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= BASE_URL ?>/views/private_rental.php">Request Private Hire Quote</a>
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/views/availability.php">Check Bus Availability</a>
                <a class="link-inline" href="<?= BASE_URL ?>/views/book_ticket.php">Book a Passenger Seat →</a>
            </div>
            <div class="hero-facts">
                <div class="hero-fact-item">
                    <strong>One 33-Seater Coach</strong>
                    <span>Shared live calendar prevents conflicts</span>
                </div>
                <div class="hero-fact-item">
                    <strong>Compulsory Driver</strong>
                    <span>Included in every private charter</span>
                </div>
                <div class="hero-fact-item">
                    <strong>Paystack Test Checkout</strong>
                    <span>Mobile Money &amp; card verification</span>
                </div>
            </div>
        </div>
        <figure class="hero-media-frame">
            <img src="<?= BASE_URL ?>/images/representative-bus.png" alt="Representative 33-seater passenger coach">
            <figcaption>Representative 33-seater coach image for illustration</figcaption>
        </figure>
    </div>
</section>

<section class="container section">
    <div class="section-head">
        <h2>Two ways to travel on one dedicated vehicle</h2>
        <p class="muted">Our existing operation centres on full-bus private hire, complemented by a proposed scheduled passenger service connecting Ho, Accra, and Aflao.</p>
    </div>

    <div class="services-asymmetric">
        <article class="service-primary-panel">
            <div>
                <div class="service-kicker">Primary Service</div>
                <h2>Private 33-Seater Bus Hire</h2>
                <p class="muted">Full-vehicle charter for families, schools, churches, businesses, and organised groups departing from Ho or travelling anywhere in Ghana.</p>
                <ul class="spec-list">
                    <li>Compulsory experienced company driver provided on every hire</li>
                    <li>Administrator-reviewed quotation tailored to distance, duration, and operating costs</li>
                    <li>Approved quotations hold the vehicle exclusively for up to 24 hours pending payment</li>
                    <li>Printable confirmed rental receipt issued immediately upon Paystack verification</li>
                </ul>
            </div>
            <div class="action-row">
                <a class="btn btn-primary" href="<?= BASE_URL ?>/views/private_rental.php">Request a Quotation</a>
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/views/availability.php">View Availability Calendar</a>
            </div>
        </article>

        <aside class="service-secondary-panel">
            <div>
                <div class="service-kicker">Proposed Secondary Service</div>
                <h3>Scheduled Intercity Trips</h3>
                <p class="muted">Demonstration scheduled departures between Ho, Accra, and Aflao with live 33-seat selection.</p>
                <ul class="spec-list">
                    <li>Choose up to 6 individual seats across VIP, Executive, or Standard cabins</li>
                    <li>10-minute temporary seat lock during checkout</li>
                    <li>Printable electronic ticket after payment verification</li>
                </ul>
            </div>
            <div>
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/views/book_ticket.php">Browse Scheduled Departures</a>
            </div>
        </aside>
    </div>
</section>

<section class="container section" style="padding-top:0.25rem;">
    <div class="section-head">
        <h2>How private bus hire works</h2>
    </div>
    <div class="process-ledger">
        <article class="process-step">
            <div class="process-num">01</div>
            <h3>Check Open Dates</h3>
            <p>Review the live single-bus availability calendar to confirm your dates do not overlap scheduled departures, active charters, or maintenance windows.</p>
        </article>
        <article class="process-step">
            <div class="process-num">02</div>
            <h3>Submit Hire Details</h3>
            <p>Provide pickup location, destination, travel dates, and group purpose. Our administrator verifies availability and issues a written quotation.</p>
        </article>
        <article class="process-step">
            <div class="process-num">03</div>
            <h3>Accept &amp; Pay Online</h3>
            <p>Review and accept your quotation within 24 hours, pay via Paystack Mobile Money or card test checkout, and retain your printable confirmation receipt.</p>
        </article>
    </div>
</section>

<section class="container section" style="padding-top:0.5rem;">
    <div class="cabin-split">
        <div>
            <h2 style="font-size:clamp(1.55rem,2.6vw,2rem);margin-bottom:0.65rem;">33-seater cabin layout</h2>
            <p class="muted" style="margin-bottom:1.1rem;">For proposed scheduled passenger journeys, the single coach is divided into three clear seating tiers configured directly in our booking map.</p>
            <a class="link-inline" href="<?= BASE_URL ?>/views/book_ticket.php">Inspect live seat map →</a>
        </div>
        <div class="cabin-rows">
            <div class="cabin-row vip">
                <div class="cabin-row-title">
                    <strong>VIP Cabin</strong>
                    <span>Seats 01–04 · 4 seats</span>
                </div>
                <p>Front-row panoramic seating with maximum legroom, priority boarding, refreshment pack, and 30kg luggage allowance.</p>
            </div>
            <div class="cabin-row exec">
                <div class="cabin-row-title">
                    <strong>Executive Cabin</strong>
                    <span>Seats 05–16 · 12 seats</span>
                </div>
                <p>Extra legroom in the mid-front cabin, priority boarding, complimentary bottled water, and 25kg luggage allowance.</p>
            </div>
            <div class="cabin-row std">
                <div class="cabin-row-title">
                    <strong>Standard Cabin</strong>
                    <span>Seats 17–33 · 17 seats</span>
                </div>
                <p>Comfortable reclining seats in an air-conditioned main and rear cabin with standard 15kg luggage allowance.</p>
            </div>
        </div>
    </div>
</section>

<section class="container section" style="padding-top:0.5rem;">
    <div class="contact-strip">
        <div>
            <h3>Planning a group journey from Ho or elsewhere in Ghana?</h3>
            <p>Ho, Volta Region (P.O. Box HP 249) · Telephone: <a class="tel-link" href="tel:+233542198325">054 219 8325</a> / <a class="tel-link" href="tel:+233208166346">020 816 6346</a></p>
        </div>
        <div class="action-row">
            <a class="btn btn-gold" href="<?= BASE_URL ?>/views/contact.php">Send an Enquiry</a>
            <a class="btn btn-secondary" href="<?= BASE_URL ?>/views/policies.php">Service Policies</a>
        </div>
    </div>
</section>
<?php include __DIR__.'/layout/footer.php';?>