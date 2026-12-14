<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of countdown timer synchronization with server expiry.
 * - Output escaping checks on passenger and booking details.
 *
 * Independently developed:
 * - Booking review page displaying held seats, fare breakdown, and status.
 * - Paystack checkout trigger and confirmed ticket link integration.
 */

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BookingController.php';
require_once __DIR__ . '/../classes/PaymentClass.php';

require_login();

$bookingId = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
if ($bookingId <= 0) {
    set_flash('error', 'Invalid booking reference.');
    header('Location: ' . BASE_URL . '/views/book_ticket.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];
$booking = get_customer_booking_ctr($bookingId, $uid);

if (!$booking) {
    set_flash('error', 'Booking record not found or access denied.');
    header('Location: ' . BASE_URL . '/views/book_ticket.php');
    exit;
}

$payObj = new PaymentClass();
$paymentReview = $payObj->review($bookingId, $uid);
$paidRecord = $payObj->paid($bookingId, $uid);
$remainingSeconds = max(0, (int)$booking['expires_unix'] - (int)$booking['server_now_unix']);

include __DIR__ . '/layout/header.php';
?>

<section class="page-banner">
    <div class="container page-banner-inner">
        <div>
            <h1>Booking Summary &amp; Checkout</h1>
            <p>Review your reserved seats and complete verified Paystack checkout before your temporary hold expires.</p>
        </div>
        <div class="action-row">
            <a class="btn btn-secondary btn-sm" href="<?= BASE_URL ?>/views/account/my_account.php">My Bookings</a>
        </div>
    </div>
</section>

<div class="container section">
    <div class="card" style="max-width: 760px; margin: 0 auto;">
        <div class="card-top">
            <div>
                <small class="muted" style="display:block;font-size:0.75rem;text-transform:uppercase;">Booking Reference</small>
                <strong style="font-size:1.1rem;color:var(--navy);"><?= e($booking['booking_ref']) ?></strong>
            </div>
            <span class="badge <?= e(pst_status_badge_class($booking['status'])) ?>"><?= e(pst_status_label($booking['status'])) ?></span>
        </div>

        <?php if ($paymentReview): ?>
            <div class="alert alert-warning">
                <strong>Payment Under Manual Review:</strong> A payment (<?= e($paymentReview['currency'] . ' ' . $paymentReview['amount']) ?>, Ref: <?= e($paymentReview['paystack_reference']) ?>) was received for this booking and flagged for administrator review (Status: <?= e(pst_status_label($paymentReview['review_status'])) ?>). <strong>Do not pay again.</strong> Please contact support if you need assistance.
            </div>
        <?php elseif ($booking['status'] === 'pending_payment'): ?>
            <div class="alert alert-warning" id="holdCountdownBanner">
                Your seats are temporarily locked until <strong><?= e(date('g:i:s A', (int)$booking['expires_unix'])) ?></strong> (Ghana time).
                Time remaining: <strong id="countdownTimer" class="tabular-nums">--:--</strong>
            </div>
        <?php elseif ($booking['status'] === 'confirmed'): ?>
            <div class="alert alert-success">
                Your booking is confirmed and paid. You can view or print your electronic ticket below.
            </div>
        <?php elseif ($booking['status'] === 'expired'): ?>
            <div class="alert alert-error">
                This temporary seat hold has expired and the seats have been released back to other passengers.
                <a href="<?= BASE_URL ?>/views/book_ticket.php?schedule_id=<?= (int)$booking['schedule_id'] ?>" style="font-weight:700;text-decoration:underline;">Select seats again</a>.
            </div>
        <?php endif; ?>

        <div class="summary-grid">
            <div class="meta-item">
                <small>Corridor</small>
                <strong><?= e($booking['origin']) ?> → <?= e($booking['destination']) ?></strong>
            </div>
            <div class="meta-item">
                <small>Departure (Ghana Time)</small>
                <strong><?= e(pst_format_dt($booking['departure_datetime'])) ?></strong>
            </div>
            <div class="meta-item">
                <small>Lead Passenger</small>
                <strong><?= e($booking['passenger_name']) ?> · <?= e($booking['passenger_phone']) ?></strong>
            </div>
            <div class="meta-item">
                <small>Email</small>
                <strong><?= e($booking['passenger_email']) ?></strong>
            </div>
        </div>

        <h3 style="margin: 1.35rem 0 0.5rem;">Reserved Seats</h3>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Seat #</th>
                        <th>Position</th>
                        <th>Cabin Class</th>
                        <th>Seat Status</th>
                        <th style="text-align:right;">Fare (GHS)</th>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    <?php foreach ($booking['seats'] as $s): ?>
                        <?php
                            $safeColor = preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $s['badge_color'])
                                ? $s['badge_color']
                                : '#1e3a5f';
                        ?>
                        <tr>
                            <td><strong>Seat <?= (int)$s['seat_number'] ?></strong></td>
                            <td><?= e(ucwords(str_replace('_', ' ', $s['seat_position']))) ?></td>
                            <td><span class="badge badge-muted" style="border-left: 4px solid <?= e($safeColor) ?>;"><?= e($s['class_name']) ?></span></td>
                            <td><?= e(ucfirst($s['seat_status'])) ?></td>
                            <td style="text-align:right;">GH₵ <?= number_format((float)$s['seat_price'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="tabular-nums">
                    <tr>
                        <th colspan="4" style="text-align:right;">Total Payable</th>
                        <th style="text-align:right;font-size:1.05rem;">GH₵ <?= number_format((float)$booking['total_amount'], 2) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="action-row" style="margin-top: 1.5rem; justify-content: space-between;">
            <a href="<?= BASE_URL ?>/views/book_ticket.php?schedule_id=<?= (int)$booking['schedule_id'] ?>" class="btn btn-secondary">
                ← Back to Seat Map
            </a>

            <?php if ($booking['status'] === 'pending_payment' && !$paymentReview && !$paidRecord): ?>
                <form method="post" action="<?= BASE_URL ?>/actions/start_payment.php" style="margin:0;">
                    <?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                    <button class="btn btn-primary" type="submit">Pay with Mobile Money or Card</button>
                </form>
            <?php elseif ($booking['status'] === 'confirmed' && $paidRecord): ?>
                <a class="btn btn-primary" href="<?= BASE_URL ?>/views/ticket.php?booking_id=<?= $bookingId ?>">View Printable E-Ticket</a>
            <?php endif; ?>
        </div>
        <p class="muted" style="font-size:0.8rem;margin-top:1rem;">Paystack test-mode checkout supports card and Mobile Money test channels. No real commercial charge is intended.</p>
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