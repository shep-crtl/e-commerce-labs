<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of autocomplete attributes and CSRF token placement.
 *
 * Independently developed:
 * - Passenger and administrator login page layout and redirect guards.
 * - Integration with authentication action and password-toggle script.
 */

require_once(__DIR__ . '/../core/core.php');
if (is_logged_in()) {
    header('Location: ' . BASE_URL . (is_admin() ? '/views/admin/index.php' : '/views/home.php'));
    exit;
}
include(__DIR__ . '/layout/header.php');
?>
<div class="container auth-wrapper">
    <div class="card auth-card">
        <h2>Sign In</h2>
        <p class="muted" style="margin-bottom:1.25rem;">Access your PAM-SHEPHERD TRANSPORT customer or administrator account.</p>
        <form method="POST" action="<?= BASE_URL ?>/actions/login_action.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="loginEmail">Email Address</label>
                <input id="loginEmail" type="email" name="customer_email" required autocomplete="email" placeholder="you@example.com">
            </div>
            <div class="form-group">
                <label for="loginPass">Password</label>
                <input id="loginPass" type="password" name="customer_pass" required autocomplete="current-password" placeholder="Enter your password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>
        <p class="auth-switch">New to PAM-SHEPHERD TRANSPORT? <a href="<?= BASE_URL ?>/views/register.php">Create an account</a></p>
    </div>
</div>
<?php include(__DIR__ . '/layout/footer.php'); ?>