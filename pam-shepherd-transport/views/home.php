<?php
require_once(__DIR__ . '/../core/core.php');
require_once(__DIR__ . '/../controllers/CustomerController.php');
$adminReady = check_admin_exists_ctr();
include(__DIR__ . '/layout/header.php');
?>

<?php if (!$adminReady): ?>
<div class="container" style="margin-top: 1rem;">
    <div class="alert alert-warning">
        <strong>Initial Setup Notice:</strong> No administrator account exists yet.
        <a href="<?= BASE_URL ?>/setup_admin.php" style="text-decoration:underline;font-weight:600;">Click here to create your secure administrator account</a>.
    </div>
</div>
<?php endif; ?>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <span class="badge badge-gold">33-Seater Executive Fleet • Volta & Greater Accra</span>
            <h1>Comfortable Intercity Travel & Private Bus Charters</h1>
            <p>Book individual seats on scheduled trips between <strong>Ho ↔ Accra</strong> and <strong>Ho ↔ Aflao</strong>, or charter our full 33-seater bus with an optional professional driver for group events and corporate trips.</p>
            <div class="hero-actions">
                <a href="<?= BASE_URL ?>/views/book_ticket.php" class="btn btn-gold">Book a Seat (33-Seater Coach)</a>
                <a href="#rental" class="btn btn-outline-light">Private Charter Info</a>
            </div>
        </div>
        <div class="card hero-card">
            <h3>Stage 2 System Status</h3>
            <p class="muted">Live 33-Seat Reservation & Hold Engine Active</p>
            <ul class="check-list">
                <li><strong>Fleet Capacity:</strong> 1 × 33-Seater Bus (Unified Availability)</li>
                <li><strong>Passenger Corridors:</strong> Ho ↔ Accra & Ho ↔ Aflao</li>
                <li><strong>Ticket Tiers:</strong> Standard, Executive & VIP (Admin-Configurable)</li>
                <li><strong>Seat Locking:</strong> Expiring Seat Holds with Double-Booking Guard</li>
            </ul>
            <div class="demo-note">
                <strong>Note:</strong> Interactive 33-seat selection is now active. Sample schedules and fares shown below are <strong>[DEMO]</strong> data.
            </div>
        </div>
    </div>
</section>

<section id="routes" class="section">
    <div class="container">
        <div class="section-head">
            <h2>Scheduled Passenger Corridors <span class="badge badge-demo">[DEMO RATES]</span></h2>
            <p class="muted">Individual seat booking with airline-style cabin categories. All seat mappings and fares are administrator-configurable.</p>
        </div>

        <div class="grid-2">
            <div class="card">
                <span class="badge badge-navy">Corridor 1</span>
                <h3>Ho ↔ Accra</h3>
                <p>Direct intercity service connecting the Volta Regional capital to Accra (~165 km, est. 3 hrs 30 mins).</p>
                <div class="rate-pills">
                    <span>Standard: GHS 95.00 <small>[DEMO]</small></span>
                    <span>Executive: GHS 130.00 <small>[DEMO]</small></span>
                    <span>VIP: GHS 170.00 <small>[DEMO]</small></span>
                </div>
                <div style="margin-top: 1rem;">
                    <a href="<?= BASE_URL ?>/views/book_ticket.php?route_id=1" class="btn btn-primary btn-sm">Select Ho → Accra Seats</a>
                    <a href="<?= BASE_URL ?>/views/book_ticket.php?route_id=2" class="btn btn-outline-dark btn-sm">Select Accra → Ho Seats</a>
                </div>
            </div>
            <div class="card">
                <span class="badge badge-navy">Corridor 2</span>
                <h3>Ho ↔ Aflao</h3>
                <p>Convenient cross-region service connecting Ho to the Aflao border corridor (~115 km, est. 2 hrs 15 mins).</p>
                <div class="rate-pills">
                    <span>Standard: GHS 70.00 <small>[DEMO]</small></span>
                    <span>Executive: GHS 100.00 <small>[DEMO]</small></span>
                    <span>VIP: GHS 135.00 <small>[DEMO]</small></span>
                </div>
                <div style="margin-top: 1rem;">
                    <a href="<?= BASE_URL ?>/views/book_ticket.php?route_id=3" class="btn btn-primary btn-sm">Select Ho → Aflao Seats</a>
                    <a href="<?= BASE_URL ?>/views/book_ticket.php?route_id=4" class="btn btn-outline-dark btn-sm">Select Aflao → Ho Seats</a>
                </div>
            </div>
        </div>

        <div class="grid-3" style="margin-top: 2rem;">
            <div class="card tier-card">
                <span class="badge badge-navy">Standard Class</span>
                <h4>Essential Comfort</h4>
                <p class="muted">Reclining air-conditioned seating, 15kg standard luggage allowance, and assigned seat guarantee.</p>
            </div>
            <div class="card tier-card">
                <span class="badge badge-teal">Executive Class</span>
                <h4>Extra Space & Priority</h4>
                <p class="muted">Enhanced legroom, priority boarding, 25kg luggage allowance, and complimentary bottled water.</p>
            </div>
            <div class="card tier-card">
                <span class="badge badge-gold">VIP Front-Row</span>
                <h4>Premium Cabin Experience</h4>
                <p class="muted">Front-row panoramic seats, maximum legroom, 30kg luggage allowance, and refreshment pack.</p>
            </div>
        </div>
    </div>
</section>

<section id="rental" class="section section-alt">
    <div class="container">
        <div class="card rental-banner">
            <div>
                <span class="badge badge-teal">Core Existing Service</span>
                <h2>Private 33-Seater Bus Charter</h2>
                <p>Planning a wedding, church convention, school excursion, or corporate retreat? Request exclusive use of our 33-seater bus for your desired duration, with the option to include an experienced PAM-SHEPHERD professional driver.</p>
                <p class="muted">Charters share the live single-bus availability calendar to ensure zero scheduling conflicts.</p>
            </div>
            <div>
                <?php if (is_logged_in()): ?>
                    <a href="<?= BASE_URL ?>/views/account/my_account.php" class="btn btn-primary">View My Account</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/views/register.php" class="btn btn-primary">Create Account to Book</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php include(__DIR__ . '/layout/footer.php'); ?>