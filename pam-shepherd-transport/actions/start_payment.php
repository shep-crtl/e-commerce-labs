<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of exception handling around gateway initialization.
 *
 * Independently developed:
 * - Authenticated ticket payment initiation endpoint.
 * - CSRF validation, booking ID handling, and Paystack checkout redirect.
 */

require_once __DIR__.'/../core/core.php';
require_once __DIR__.'/../classes/PaymentClass.php';
require_login();
if($_SERVER['REQUEST_METHOD']!=='POST'||!verify_csrf_token($_POST['csrf_token']??null)){http_response_code(403);exit('Invalid request.');}
$id=(int)($_POST['booking_id']??0);
try { $url=(new PaymentClass())->start($id,(int)$_SESSION['user_id']); header('Location: '.$url); exit; }
catch(Throwable $e){error_log('Checkout: '.$e->getMessage());set_flash('error','Checkout could not start. Check configuration or reservation status.');header('Location: '.BASE_URL.'/views/booking_summary.php?booking_id='.$id);exit;}
