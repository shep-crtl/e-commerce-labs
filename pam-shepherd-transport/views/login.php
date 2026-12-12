<?php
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
        <p class="muted">Access your PAM-SHEPHERD TRANSPORT passenger or administrator account.</p>
        <form method="POST" action="<?= BASE_URL ?>/actions/login_action.php">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="customer_email" required placeholder="you@example.com">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="customer_pass" required placeholder="Enter your password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
        <p class="auth-switch">Don't have an account? <a href="<?= BASE_URL ?>/views/register.php">Register here</a></p>
    </div>
</div>
<?php include(__DIR__ . '/layout/footer.php'); ?>