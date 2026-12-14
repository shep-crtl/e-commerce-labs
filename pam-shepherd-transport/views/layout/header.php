<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of flash message alert rendering and escaping.
 *
 * Independently developed:
 * - Shared HTML document head, responsive navbar, and role-based menu links.
 * - Logout CSRF form and stylesheet integration.
 */

require_once(__DIR__ . '/../../core/core.php');
$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$currentPath   = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$isNavActive   = static function (string $target) use ($currentScript, $currentPath): string {
    if ($target === 'home') {
        return ($currentScript === 'home.php' || $currentScript === 'index.php') && strpos($currentPath, '/admin/') === false ? ' is-active' : '';
    }
    if ($target === 'admin') {
        return strpos($currentPath, '/views/admin/') !== false ? ' is-active' : '';
    }
    if ($target === 'account') {
        return strpos($currentPath, '/views/account/') !== false ? ' is-active' : '';
    }
    return $currentScript === $target ? ' is-active' : '';
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?> — Private 33-Seater Bus Hire &amp; Passenger Travel</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav-container">
        <a href="<?= BASE_URL ?>/home.php" class="brand" aria-label="PAM-SHEPHERD TRANSPORT Home">
            <img src="<?= BASE_URL ?>/images/company-logo.jpeg" alt="PAM-SHEPHERD TRANSPORT" class="brand-logo">
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Toggle Menu" aria-controls="mainNav" aria-expanded="false" type="button">☰</button>

        <nav class="main-nav" id="mainNav" aria-label="Primary Navigation">
            <div class="nav-links">
                <a href="<?= BASE_URL ?>/home.php" class="nav-link<?= $isNavActive('home') ?>">Home</a>
                <a href="<?= BASE_URL ?>/views/private_rental.php" class="nav-link<?= $isNavActive('private_rental.php') ?>">Private Hire</a>
                <a href="<?= BASE_URL ?>/views/book_ticket.php" class="nav-link<?= $isNavActive('book_ticket.php') ?>">Book a Trip</a>
                <a href="<?= BASE_URL ?>/views/availability.php" class="nav-link<?= $isNavActive('availability.php') ?>">Availability</a>
                <a href="<?= BASE_URL ?>/views/about.php" class="nav-link<?= $isNavActive('about.php') ?>">About</a>
                <a href="<?= BASE_URL ?>/views/contact.php" class="nav-link<?= $isNavActive('contact.php') ?>">Contact</a>
            </div>
            <div class="nav-auth">
                <?php if (is_logged_in()): ?>
                    <?php if (is_admin()): ?>
                        <a href="<?= BASE_URL ?>/views/admin/index.php" class="btn btn-gold btn-sm<?= $isNavActive('admin') ?>">Operations Dashboard</a>
                    <?php else: ?>
                        <a href="<?= BASE_URL ?>/views/account/my_account.php" class="nav-link<?= $isNavActive('account') ?>">My Account</a>
                        <span class="nav-user-chip"><?= e($_SESSION['user_name']) ?></span>
                    <?php endif; ?>
                    <form method="post" action="<?= BASE_URL ?>/logout.php" class="nav-logout-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-secondary btn-sm">Logout</button>
                    </form>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/views/login.php" class="nav-link<?= $isNavActive('login.php') ?>">Sign In</a>
                    <a href="<?= BASE_URL ?>/views/register.php" class="btn btn-primary btn-sm">Register</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>

<?php $flash = get_flash(); if ($flash): ?>
    <div class="container" style="margin-top: 1rem;">
        <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    </div>
<?php endif; ?>
<main>