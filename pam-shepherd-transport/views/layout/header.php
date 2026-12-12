<?php require_once(__DIR__ . '/../../core/core.php'); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?> — Reliable 33-Seater Passenger & Private Charter Services</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container nav-container">
        <a href="<?= BASE_URL ?>/views/home.php" class="brand">
            <span class="brand-mark">PST</span>
            <span class="brand-text">
                <strong>PAM-SHEPHERD</strong>
                <small>TRANSPORT GHANA</small>
            </span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Toggle Menu">☰</button>

        <nav class="main-nav" id="mainNav">
            <a href="<?= BASE_URL ?>/views/home.php">Home</a>
            <a href="<?= BASE_URL ?>/views/book_ticket.php" class="nav-pill">Book Ticket</a>
            <a href="<?= BASE_URL ?>/views/home.php#rental">Private Bus Rental</a>
            <?php if (is_logged_in()): ?>
                <?php if (is_admin()): ?>
                    <a href="<?= BASE_URL ?>/views/admin/index.php" class="nav-pill">Admin Dashboard</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/views/account/my_account.php">My Account</a>
                <?php endif; ?>
                <span class="nav-user">Hi, <?= e($_SESSION['user_name']) ?></span>
                <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/views/login.php">Login</a>
                <a href="<?= BASE_URL ?>/views/register.php" class="btn btn-gold btn-sm">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php $flash = get_flash(); if ($flash): ?>
    <div class="container" style="margin-top: 1rem;">
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    </div>
<?php endif; ?>
<main>