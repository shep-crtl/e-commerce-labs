<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of HTML5 input constraints on registration fields.
 *
 * Independently developed:
 * - Passenger account registration form layout and logged-in redirect guard.
 * - CSRF integration and submission wiring to register_action.php.
 */

require_once(__DIR__ . '/../core/core.php');
if (is_logged_in()) {
    header('Location: ' . BASE_URL . (is_admin() ? '/views/admin/index.php' : '/home.php'));
    exit;
}
include(__DIR__ . '/layout/header.php');
?>
<div class="container auth-wrapper">
    <div class="card auth-card" style="max-width:560px;">
        <h2>Create Customer Account</h2>
        <p class="muted" style="margin-bottom:1.25rem;">Register to request private 33-seater bus hire quotations or book seats on Ho–Accra and Ho–Aflao trips.</p>
        <form method="POST" action="<?= BASE_URL ?>/actions/register_action.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="regName">Full Name</label>
                <input id="regName" type="text" name="customer_name" required maxlength="100" autocomplete="name" placeholder="Kwame Mensah">
            </div>
            <div class="form-group">
                <label for="regEmail">Email Address</label>
                <input id="regEmail" type="email" name="customer_email" required maxlength="100" autocomplete="email" placeholder="kwame@example.com">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="regCountry">Country</label>
                    <input id="regCountry" type="text" name="customer_country" required maxlength="50" value="Ghana">
                </div>
                <div class="form-group">
                    <label for="regCity">City / Town</label>
                    <input id="regCity" type="text" name="customer_city" required maxlength="50" placeholder="Ho / Accra / Aflao">
                </div>
            </div>
            <div class="form-group">
                <label for="regContact">Phone Number</label>
                <input id="regContact" type="tel" name="customer_contact" required maxlength="20" autocomplete="tel" placeholder="054XXXXXXX">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="regPass">Password (min. 8 characters)</label>
                    <input id="regPass" type="password" name="customer_pass" required minlength="8" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="regConfirm">Confirm Password</label>
                    <input id="regConfirm" type="password" name="customer_pass_confirm" required minlength="8" autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>
        <p class="auth-switch">Already registered? <a href="<?= BASE_URL ?>/views/login.php">Sign in</a></p>
    </div>
</div>
<?php include(__DIR__ . '/layout/footer.php'); ?>