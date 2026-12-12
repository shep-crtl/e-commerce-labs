<?php
require_once(__DIR__ . '/core/core.php');
require_once(__DIR__ . '/controllers/CustomerController.php');

if (check_admin_exists_ctr()) {
    set_flash('warning', 'Administrator setup is already complete. Please log in.');
    header('Location: ' . BASE_URL . '/views/login.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Refresh and try again.';
    } else {
        $name     = trim($_POST['admin_name'] ?? '');
        $email    = trim($_POST['admin_email'] ?? '');
        $city     = trim($_POST['admin_city'] ?? 'Ho');
        $contact  = trim($_POST['admin_contact'] ?? '');
        $password = $_POST['admin_pass'] ?? '';
        $confirm  = $_POST['admin_pass_confirm'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $contact === '' || strlen($password) < 8) {
            $error = 'All fields are required and the password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (check_email_exists_ctr($email)) {
            $error = 'This email is already registered.';
        } elseif (register_customer_ctr($name, $email, $password, 'Ghana', $city, $contact, 1)) {
            set_flash('success', 'Administrator account created successfully! This setup page is now locked.');
            header('Location: ' . BASE_URL . '/views/login.php');
            exit;
        } else {
            $error = 'Database error while creating administrator. Ensure pam_shepherd_transport.sql was imported.';
        }
    }
}

include(__DIR__ . '/views/layout/header.php');
?>
<div class="container auth-wrapper">
    <div class="card auth-card">
        <span class="badge badge-gold">One-Time Initial Setup</span>
        <h2>Create Administrator Account</h2>
        <p class="muted">No default admin password is stored in the database. Create your secure administrator account below. Once submitted, this page automatically locks.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Administrator Full Name</label>
                <input type="text" name="admin_name" required placeholder="e.g., Operations Manager">
            </div>
            <div class="form-group">
                <label>Administrator Email</label>
                <input type="email" name="admin_email" required placeholder="admin@pamshepherdtransport.com">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Base City</label>
                    <input type="text" name="admin_city" required value="Ho">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="admin_contact" required placeholder="024XXXXXXX">
                </div>
            </div>
            <div class="form-group">
                <label>Strong Password (min. 8 characters)</label>
                <input type="password" name="admin_pass" required minlength="8">
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="admin_pass_confirm" required minlength="8">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Create Administrator & Lock Setup</button>
        </form>
    </div>
</div>
<?php include(__DIR__ . '/views/layout/footer.php'); ?>