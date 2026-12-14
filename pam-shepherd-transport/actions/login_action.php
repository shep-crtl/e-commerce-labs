<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of session ID regeneration timing on login.
 * - Suggestions for email normalization before lookup.
 *
 * Independently developed:
 * - User authentication flow and credential verification.
 * - Role-based post-login routing for administrators and passengers.
 */

require_once(__DIR__ . '/../core/core.php');
require_once(__DIR__ . '/../controllers/CustomerController.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/views/login.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Invalid security token. Please try again.');
    header('Location: ' . BASE_URL . '/views/login.php');
    exit;
}

$email    = is_string($_POST['customer_email'] ?? null) ? strtolower(trim($_POST['customer_email'])) : '';
$password = is_string($_POST['customer_pass'] ?? null) ? $_POST['customer_pass'] : '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
    set_flash('error', 'Please enter a valid email and password.');
    header('Location: ' . BASE_URL . '/views/login.php');
    exit;
}

$user = login_customer_ctr($email, $password);

if (!$user) {
    set_flash('error', 'Invalid email address or password.');
    header('Location: ' . BASE_URL . '/views/login.php');
    exit;
}

session_regenerate_id(true);
$_SESSION['csrf_token']   = bin2hex(random_bytes(32));
$_SESSION['user_id']      = (int)$user['customer_id'];
$_SESSION['user_name']    = $user['customer_name'];
$_SESSION['user_email']   = $user['customer_email'];
$_SESSION['user_contact'] = $user['customer_contact'];
$_SESSION['user_role']    = (int)$user['user_role'];

set_flash('success', 'Welcome back, ' . $user['customer_name'] . '!');

if ((int)$user['user_role'] === 1) {
    header('Location: ' . BASE_URL . '/views/admin/index.php');
} else {
    header('Location: ' . BASE_URL . '/home.php');
}
exit;
?>