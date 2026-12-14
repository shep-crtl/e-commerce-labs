<?php
/*
 * AI Contribution: 10%
 * Independent Contribution: 90%
 *
 * AI-assisted sections:
 * - Code review of trusted payment origin constant structure.
 *
 * Independently developed:
 * - Paystack API key configuration and callback origin constants.
 */

// Paystack Configuration (Ghanaian Cedis - GHS)
// Test keys only. Use http://localhost for local testing.
define('PST_PAYMENT_ORIGIN', 'http://169.239.251.102:442');
if (!defined('PAYSTACK_PUBLIC_KEY')) {
    define('PAYSTACK_PUBLIC_KEY', 'REPLACE_WITH_TEST_KEY');
}
if (!defined('PAYSTACK_SECRET_KEY')) {
    define('PAYSTACK_SECRET_KEY', 'REPLACE_WITH_TEST_KEY');
}
if (!defined('PAYSTACK_CURRENCY')) {
    define('PAYSTACK_CURRENCY', 'GHS');
}
?>