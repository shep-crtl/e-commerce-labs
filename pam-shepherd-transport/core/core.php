<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of session cookie security flags (HttpOnly, SameSite).
 * - Helper function formatting for HTML escaping and CSRF tokens.
 *
 * Independently developed:
 * - Application bootstrap, Ghana timezone configuration, and BASE_URL resolution.
 * - Authentication guards, role checks, and flash message helpers.
 */

date_default_timezone_set('Africa/Accra');

// Explicit application folder, including Apache UserDir paths.
$script = $_SERVER['SCRIPT_NAME'] ?? '';
if (!preg_match('~^(.*/pam-shepherd-transport)(?:/|$)~', $script, $match)) { http_response_code(500); exit('Application path is not configured.'); }
define('BASE_URL', $match[1]);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) {
    session_name('PSTSESSID');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['lifetime'=>0,'path'=>BASE_URL.'/', 'httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off','samesite'=>'Lax']);
    session_start();
}

define('APP_NAME', 'PAM-SHEPHERD TRANSPORT');

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_token($token): bool {
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function pst_status_label(string $status): string {
    $map = [
        'pending_payment'         => 'Pending Payment',
        'confirmed'               => 'Confirmed',
        'expired'                 => 'Expired',
        'cancelled'               => 'Cancelled',
        'pending_review'          => 'Pending Review',
        'quoted_awaiting_payment' => 'Quoted — Awaiting Payment',
        'confirmed_paid'          => 'Confirmed & Paid',
        'completed'               => 'Completed',
        'rejected'                => 'Rejected',
        'quote_expired'           => 'Quotation Expired',
        'scheduled'               => 'Scheduled',
        'departed'                => 'Departed',
        'open'                    => 'Open',
        'resolved'                => 'Resolved',
        'refund_initiated'        => 'Refund Initiated',
        'reassignment'            => 'Reassignment',
        'ticket_booking'          => 'Ticket Booking',
        'private_rental'          => 'Private Rental',
        'scheduled_trip'          => 'Scheduled Trip',
        'maintenance'             => 'Maintenance',
        'company_use'             => 'Company Use',
        'success'                 => 'Verified',
        'mobile_money'            => 'Mobile Money',
        'card'                    => 'Card',
    ];
    return $map[$status] ?? ucwords(str_replace('_', ' ', $status));
}

function pst_status_badge_class(string $status): string {
    $map = [
        'confirmed'               => 'badge-success',
        'confirmed_paid'          => 'badge-success',
        'completed'               => 'badge-navy',
        'resolved'                => 'badge-success',
        'success'                 => 'badge-success',
        'scheduled'               => 'badge-teal',
        'pending_payment'         => 'badge-gold',
        'pending_review'          => 'badge-gold',
        'quoted_awaiting_payment' => 'badge-gold',
        'open'                    => 'badge-gold',
        'refund_initiated'        => 'badge-gold',
        'reassignment'            => 'badge-navy',
        'expired'                 => 'badge-muted',
        'quote_expired'           => 'badge-muted',
        'cancelled'               => 'badge-error',
        'rejected'                => 'badge-error',
    ];
    return $map[$status] ?? 'badge-muted';
}

function pst_format_dt(?string $dt): string {
    if (!$dt) return '—';
    $ts = strtotime($dt);
    return $ts ? date('D, M j, Y · g:i A', $ts) : $dt;
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function is_logged_in(): bool {
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool {
    return is_logged_in() && isset($_SESSION['user_role']) && (int)$_SESSION['user_role'] === 1;
}

function require_login(): void {
    if (!is_logged_in()) {
        set_flash('warning', 'Please log in to continue.');
        header('Location: ' . BASE_URL . '/views/login.php');
        exit;
    }
}

function require_admin(): void {
    if (!is_admin()) {
        set_flash('error', 'Administrator access required.');
        header('Location: ' . BASE_URL . '/views/login.php');
        exit;
    }
}
?>