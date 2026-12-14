<?php
/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * - Code review of mobile navigation toggle script behavior.
 *
 * Independently developed:
 * - Shared site footer layout, navigation links, and script includes.
 */

?></main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <h4>PAM-SHEPHERD TRANSPORT</h4>
            <p>Family-owned Ghanaian transport business based in Ho, Volta Region (P.O. Box HP 249), operating a 33-seater coach for private hire across Ghana.</p>
            <p style="margin-top:0.55rem;">Tel: <a href="tel:+233542198325">054 219 8325</a> / <a href="tel:+233208166346">020 816 6346</a></p>
        </div>
        <div>
            <h4>Services</h4>
            <ul>
                <li><a href="<?= BASE_URL ?>/views/private_rental.php">Private 33-Seater Bus Hire</a></li>
                <li><a href="<?= BASE_URL ?>/views/availability.php">Bus Availability Calendar</a></li>
                <li><a href="<?= BASE_URL ?>/views/book_ticket.php">Proposed Ho ↔ Accra Trips</a></li>
                <li><a href="<?= BASE_URL ?>/views/book_ticket.php">Proposed Ho ↔ Aflao Trips</a></li>
            </ul>
        </div>
        <div>
            <h4>Company &amp; Policies</h4>
            <ul>
                <li><a href="<?= BASE_URL ?>/views/about.php">About Us</a></li>
                <li><a href="<?= BASE_URL ?>/views/contact.php">Contact &amp; Enquiries</a></li>
                <li><a href="<?= BASE_URL ?>/views/policies.php#privacy">Privacy Policy</a></li>
                <li><a href="<?= BASE_URL ?>/views/policies.php#terms">Terms of Service</a></li>
                <li><a href="<?= BASE_URL ?>/views/policies.php#cancellations">Cancellation &amp; Refunds</a></li>
            </ul>
        </div>
        <div>
            <h4>Academic Demonstration</h4>
            <div class="demo-footer-box">
                This website is an academic demonstration using Paystack test-mode payments. Sample fares and schedules are not binding commercial bookings.
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            © <?= date('Y') ?> PAM-SHEPHERD TRANSPORT · Ho, Volta Region, Ghana.
        </div>
    </div>
</footer>
<script>
document.getElementById('navToggle')?.addEventListener('click', function () {
    const nav=document.getElementById('mainNav'); if(nav) this.setAttribute('aria-expanded',String(nav.classList.toggle('open')));
});
</script>
<script src="<?= BASE_URL ?>/js/password-toggle.js" defer></script>
</body>
</html>