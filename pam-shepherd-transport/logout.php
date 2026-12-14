<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of session cookie cleanup parameters.
 * - Edge-case check for POST-only logout CSRF enforcement.
 *
 * Independently developed:
 * - Session destruction logic and user logout workflow.
 * - Flash messaging and post-logout redirect handling.
 */

require_once __DIR__ . '/core/core.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($_POST['csrf_token'] ?? null) || !verify_csrf_token($_POST['csrf_token'])) { http_response_code(403); exit('Invalid request.'); }
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

session_start();
set_flash('success', 'You have been logged out safely.');
header('Location: ' . BASE_URL . '/home.php');
exit;
?>