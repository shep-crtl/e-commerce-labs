<?php
require_once(__DIR__ . '/../../core/core.php');
require_admin();
require_once(__DIR__ . '/../../controllers/CustomerController.php');

$tables = [
    'customer'           => 'Registered Users & Admins',
    'routes'             => 'Active Corridors',
    'ticket_classes'     => 'Ticket Classes (Std/Exec/VIP)',
    'route_class_prices' => 'Route Fare Matrix [DEMO]',
    'bus_seat_config'    => '33-Seat Layout Config',
    'bus_allocations'    => 'Single-Bus Allocations',
    'schedules'          => 'Scheduled Departures [DEMO]',
    'bookings'           => 'Passenger Bookings',
    'booking_seats'      => 'Seat Holds & Reservations',
    'private_rentals'    => 'Private Bus Rentals',
    'payments'           => 'Paystack Transactions',
    'enquiries'          => 'Customer Enquiries',
    'system_settings'    => 'System Configuration Keys'
];

include(__DIR__ . '/../layout/header.php');
?>
<div class="container section">
    <div class="section-head">
        <span class="badge badge-gold">Administrator Control Panel</span>
        <h2>PAM-SHEPHERD TRANSPORT â€” Stage 1 System Overview</h2>
        <p class="muted">Authenticated as <strong><?= e($_SESSION['user_name']) ?></strong>. Database schema (13 relational tables) verified active.</p>
    </div>

    <div class="grid-3">
        <div class="card stat-card">
            <span class="muted">Configured Routes</span>
            <h3><?= get_table_row_count_ctr('routes') ?></h3>
        </div>
        <div class="card stat-card">
            <span class="muted">Configured Bus Seats</span>
            <h3><?= get_table_row_count_ctr('bus_seat_config') ?> / 33</h3>
        </div>
        <div class="card stat-card">
            <span class="muted">Registered Accounts</span>
            <h3><?= get_table_row_count_ctr('customer') ?></h3>
        </div>
    </div>

    <div class="card" style="margin-top: 2rem;">
        <h3>Database Schema Verification (13 Tables)</h3>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Table Name</th>
                        <th>Purpose</th>
                        <th>Current Rows</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i = 1; foreach ($tables as $tbl => $desc): ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><code><?= e($tbl) ?></code></td>
                        <td><?= e($desc) ?></td>
                        <td><strong><?= get_table_row_count_ctr($tbl) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include(__DIR__ . '/../layout/footer.php'); ?>