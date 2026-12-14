<?php
/*
 * AI Contribution: 20%
 * Independent Contribution: 80%
 *
 * AI-assisted sections:
 * - Code review of regex validation for Paystack transaction references.
 * - Verification of logged-in user ownership check before redirect.
 *
 * Independently developed:
 * - Paystack payment callback handling and verification trigger.
 * - Flash notification logic for confirmed vs. review-flagged payments.
 */

require_once __DIR__.'/../core/core.php';
require_once __DIR__.'/../classes/PaymentClass.php';
$ref=$_GET['reference']??'';
try {
 if(!is_string($ref)||!preg_match('/^PST-[a-f0-9]{32}$/D',$ref)) throw new RuntimeException('Invalid reference.');
 $r=(new PaymentClass())->verify($ref);
 if(is_logged_in()&&(int)$_SESSION['user_id']===$r['customer_id']){
 set_flash($r['review']?'warning':'success',$r['review']?'Payment received; manual review required. Do not pay again.':'Payment verified and booking confirmed.');
 header('Location: '.BASE_URL.'/views/booking_summary.php?booking_id='.$r['booking_id']);exit;}
 set_flash('warning','Payment processed. Sign in to check your booking.');
} catch(Throwable $e){error_log('Payment verification: '.$e->getMessage());set_flash('warning','Payment not confirmed. If charged, do not pay again; retry verification from My Account or contact support.');}
header('Location: '.BASE_URL.(is_logged_in()?'/views/account/my_account.php':'/views/login.php'));exit;
