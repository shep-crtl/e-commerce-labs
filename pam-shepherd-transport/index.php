<?php
/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * - Code review of entry-point bootstrap and include order.
 *
 * Independently developed:
 * - Application root entry point and core initialization flow.
 * - Integration with the main landing view.
 */

require_once __DIR__ . '/core/core.php';
include __DIR__ . '/views/home.php';
?>