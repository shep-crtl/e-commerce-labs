<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of input length and phone format validation.
 * - Initial suggestions for duplicate email error feedback.
 *
 * Independently developed:
 * - Passenger registration workflow and form data processing.
 * - CSRF checks, account creation via CustomerController, and login redirect.
 */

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

$name     = is_string($_POST['customer_name'] ?? null) ? trim($_POST['customer_name']) : '';
$email    = is_string($_POST['customer_email'] ?? null) ? strtolower(trim($_POST['customer_email'])) : '';
$password = is_string($_POST['customer_pass'] ?? null) ? $_POST['customer_pass'] : '';
$confirm  = is_string($_POST['customer_pass_confirm'] ?? null) ? $_POST['customer_pass_confirm'] : '';
$country  = is_string($_POST['customer_country'] ?? null) ? trim($_POST['customer_country']) : 'Ghana';
$city     = is_string($_POST['customer_city'] ?? null) ? trim($_POST['customer_city']) : '';
$contact  = is_string($_POST['customer_contact'] ?? null) ? trim($_POST['customer_contact']) : '';

if (
    $name === '' || mb_strlen($name) > 100 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100 ||
    strlen($password) < 8 ||
    $country === '' || mb_strlen($country) > 50 ||
    $city === '' || mb_strlen($city) > 50 ||
    !preg_match('/^[+0-9 ()-]{7,20}$/D', $contact)
) {
    set_flash('error', 'Please complete all required fields with a valid email, phone number, and a password of at least 8 characters.');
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

set_flash('error', 'Unable to complete registration. Please try again.');
header('Location: ' . BASE_URL . '/views/register.php');
exit;
?>