<?php
require_once(__DIR__ . '/../../core/core.php');
require_login();
include(__DIR__ . '/../layout/header.php');
?>
<div class="container section">
    <div class="card">
        <span class="badge badge-teal">Passenger Profile</span>
        <h2>Welcome, <?= e($_SESSION['user_name']) ?></h2>
        <p class="muted">Email: <?= e($_SESSION['user_email']) ?> | Phone: <?= e($_SESSION['user_contact'] ?? 'N/A') ?></p>
        <div class="demo-note" style="margin-top:1rem;">
            Your passenger ticket history and private bus rental requests will appear here once Stage 2 & Stage 3 are completed.
        </div>
    </div>
</div>
<?php include(__DIR__ . '/../layout/footer.php'); ?>