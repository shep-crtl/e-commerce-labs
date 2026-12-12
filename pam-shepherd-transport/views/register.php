<?php
require_once(__DIR__ . '/../core/core.php');
if (is_logged_in()) {
    header('Location: ' . BASE_URL . '/views/home.php');
    exit;
}
include(__DIR__ . '/layout/header.php');
?>
<div class="container auth-wrapper">
    <div class="card auth-card">
        <h2>Create Passenger Account</h2>
        <p class="muted">Register to book seats on Hoâ€“Accra & Hoâ€“Aflao trips or request private bus charters.</p>
        <form method="POST" action="<?= BASE_URL ?>/actions/register_action.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="customer_name" required placeholder="Kwame Mensah">
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="customer_email" required placeholder="kwame@example.com">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Country</label>
                    <input type="text" name="customer_country" required value="Ghana">
                </div>
                <div class="form-group">
                    <label>City / Town</label>
                    <input type="text" name="customer_city" required placeholder="Ho / Accra / Aflao">
                </div>
            </div>
            <div class="form-group">
                <label>Phone Number (for SMS/Trip Updates)</label>
                <input type="text" name="customer_contact" required placeholder="024XXXXXXX">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Password (min. 8 chars)</label>
                    <input type="password" name="customer_pass" required minlength="8">
                </div>
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="customer_pass_confirm" required minlength="8">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>
        <p class="auth-switch">Already registered? <a href="<?= BASE_URL ?>/views/login.php">Sign in</a></p>
    </div>
</div>
<?php include(__DIR__ . '/layout/footer.php'); ?>