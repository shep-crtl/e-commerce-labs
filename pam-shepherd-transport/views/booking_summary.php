<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BookingController.php';

require_login();

$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
if ($bookingId <= 0) {
    set_flash('error', 'Invalid booking reference.');
    header('Location: ' . BASE_URL . '/views/book_ticket.php');
    exit;
}

$booking = get_customer_booking_ctr($bookingId, (int)$_SESSION['user_id']);

if (!$booking) {
    set_flash('error', 'Booking record not found or access denied.');
    header('Location: ' . BASE_URL . '/views/book_ticket.php');
    exit;
}

$remainingSeconds = max(0, (int)$booking['expires_unix'] - (int)$booking['server_now_unix']);

include __DIR__ . '/layout/header.php';
?>

<div class="container section">
    <div class="auth-card" style="max-width: 680px;">
        <div class="card-top">
            <span class="badge badge-gold">Booking Reference: <?= e($booking['booking_ref']) ?></span>
            <?php if ($booking['status'] === 'pending_payment'): ?>
                <span class="badge badge-demo">Status: Temporarily Held</span>
            <?php elseif ($booking['status'] === 'confirmed'): ?>
                <span class="badge badge-success">Status: Confirmed</span>
            <?php else: ?>
                <span class="badge badge-error">Status: <?= e(ucfirst($booking['status'])) ?></span>
            <?php endif; ?>
        </div>

        <h2>Seat Hold & Trip Summary</h2>

        <?php if ($booking['status'] === 'pending_payment'): ?>
            <div class="alert alert-warning" id="holdCountdownBanner">
                Your seats are locked until <strong><?= e(date('g:i:s A', (int)$booking['expires_unix'])) ?></strong>.
                Time remaining: <strong id="countdownTimer">--:--</strong>
            </div>
        <?php elseif ($booking['status'] === 'expired'): ?>
            <div class="alert alert-error">
                This temporary seat hold has expired and the seats have been released back to other passengers.
                <a href="<?= BASE_URL ?>/views/book_ticket.php?schedule_id=<?= (int)$booking['schedule_id'] ?>">Select seats again</a>.
            </div>
        <?php endif; ?>

        <div class="summary-grid">
            <div>
                <small class="muted">Corridor</small>
                <p><strong><?= e($booking['origin']) ?> → <?= e($booking['destination']) ?></strong></p>
            </div>
            <div>
                <small class="muted">Departure</small>
                <p><strong><?= e(date('D, M j, Y - g:i A', strtotime($booking['departure_datetime']))) ?></strong></p>
            </div>
            <div>
                <small class="muted">Passenger</small>
                <p><strong><?= e($booking['passenger_name']) ?></strong> (<?= e($booking['passenger_phone']) ?>)</p>
            </div>
            <div>
                <small class="muted">Email</small>
                <p><strong><?= e($booking['passenger_email']) ?></strong></p>
            </div>
        </div>

        <h3 style="margin-top: 1.25rem;">Reserved Seats</h3>
        <table class="data-table" style="margin-top: 0.5rem;">
            <thead>
                <tr>
                    <th>Seat #</th>
                    <th>Position</th>
                    <th>Cabin Class</th>
                    <th>Seat Status</th>
                    <th>Fare (GHS)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($booking['seats'] as $s): ?>
                    <?php
                        $safeColor = preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $s['badge_color'])
                            ? $s['badge_color']
                            : '#1e3a5f';
                    ?>
                    <tr>
                        <td><strong>Seat <?= (int)$s['seat_number'] ?></strong></td>
                        <td><?= e(ucwords(str_replace('_', ' ', $s['seat_position']))) ?></td>
                        <td><span class="badge" style="border-left: 4px solid <?= e($safeColor) ?>;"><?= e($s['class_name']) ?></span></td>
                        <td><?= e(ucfirst($s['seat_status'])) ?></td>
                        <td>GH₵ <?= number_format((float)$s['seat_price'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="4" style="text-align:right;">Total Payable:</th>
                    <th>GH₵ <?= number_format((float)$booking['total_amount'], 2) ?></th>
                </tr>
            </tfoot>
        </table>

        <div style="margin-top: 1.5rem; display: flex; flex-wrap: wrap; gap: 0.75rem; justify-content: space-between;">
            <a href="<?= BASE_URL ?>/views/book_ticket.php?schedule_id=<?= (int)$booking['schedule_id'] ?>" class="btn btn-outline-dark">
                ← Back to Seat Map
            </a>

            <?php if ($booking['status'] === 'pending_payment'): ?>
                <span class="stage-pill">Paystack Mobile Money & Card Checkout • Connects in Stage 3</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($booking['status'] === 'pending_payment'): ?>
<script>
(function() {
    let remaining = <?= (int)$remainingSeconds ?>;
    const deadlineMs = Date.now() + (remaining * 1000);
    const timerEl = document.getElementById('countdownTimer');

    function tick() {
        const secsLeft = Math.max(0, Math.ceil((deadlineMs - Date.now()) / 1000));
        if (secsLeft <= 0) {
            timerEl.textContent = '00:00 (Expired)';
            setTimeout(() => window.location.reload(), 1200);
            return;
        }
        const mins = Math.floor(secsLeft / 60);
        const secs = secsLeft % 60;
        timerEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
<?php endif; ?>

<?php include __DIR__ . '/layout/footer.php'; ?>