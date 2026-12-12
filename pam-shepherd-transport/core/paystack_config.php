<?php
// Paystack Configuration (Ghanaian Cedis - GHS)
// Replace test keys with your Paystack merchant keys for live/test verification
if (!defined('PAYSTACK_PUBLIC_KEY')) {
    define('PAYSTACK_PUBLIC_KEY', 'pk_test_your_public_key_here');
}
if (!defined('PAYSTACK_SECRET_KEY')) {
    define('PAYSTACK_SECRET_KEY', 'sk_test_your_secret_key_here');
}
if (!defined('PAYSTACK_CURRENCY')) {
    define('PAYSTACK_CURRENCY', 'GHS');
}
?>