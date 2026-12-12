<?php
require_once(__DIR__ . '/../core/core.php');
require_once(__DIR__ . '/../controllers/CustomerController.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/views/register.php');
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Invalid security token. Please try again.');
    header('Location: ' . BASE_URL . '/views/register.php');
    exit;
}

$name     = trim($_POST['customer_name'] ?? '');
$email    = trim($_POST['customer_email'] ?? '');
$password = $_POST['customer_pass'] ?? '';
$confirm  = $_POST['customer_pass_confirm'] ?? '';
$country  = trim($_POST['customer_country'] ?? 'Ghana');
$city     = trim($_POST['customer_city'] ?? '');
$contact  = trim($_POST['customer_contact'] ?? '');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || $city === '' || $contact === '') {
    set_flash('error', 'Please complete all required fields with a valid email and a password of at least 8 characters.');
    header('Location: ' . BASE_URL . '/views/register.php');
    exit;
}

if ($password !== $confirm) {
    set_flash('error', 'Passwords do not match.');
    header('Location: ' . BASE_URL . '/views/register.php');
    exit;
}

if (check_email_exists_ctr($email)) {
    set_flash('error', 'An account with this email address already exists.');
    header('Location: ' . BASE_URL . '/views/register.php');
    exit;
}

if (register_customer_ctr($name, $email, $password, $country, $city, $contact, 2)) {
    set_flash('success', 'Registration successful! Please log in to your account.');
    header('Location: ' . BASE_URL . '/views/login.php');
    exit;
}

set_flash('error', 'Unable to complete registration. Please verify your database connection.');
header('Location: ' . BASE_URL . '/views/register.php');
exit;
?>