<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of rental payment reference regex format.
 *
 * Independently developed:
 * - Private rental Paystack callback handler and verification flow.
 * - Session-aware redirect and user status messaging.
 */

require_once __DIR__.'/../core/core.php';require_once __DIR__.'/../classes/RentalPaymentClass.php';
try{
    $ref=$_GET['reference']??'';
    if(!is_string($ref)||!preg_match('/^PSTRPAY-[a-f0-9]{32}$/D',$ref))throw new RuntimeException('Invalid reference.');
    $r=(new RentalPaymentClass())->verify($ref);
    if(is_logged_in()&&(int)$_SESSION['user_id']===$r['customer_id']){
        set_flash($r['review']?'warning':'success',$r['review']?'Payment received; manual review required. Do not pay again.':'Rental payment verified and confirmed. Your receipt is ready.');
        header('Location: '.BASE_URL.($r['review']?'/views/private_rental.php':'/views/rental_receipt.php?rental_id='.$r['rental_id']));exit;
    }
    set_flash($r['review']?'warning':'success',$r['review']?'Payment received; manual review required. Do not pay again.':'Rental payment verified. Sign in to view your rental receipt.');
}catch(Throwable $e){error_log($e->getMessage());set_flash('warning','Payment not confirmed. If charged, retry verification or contact support before paying again.');}
header('Location: '.BASE_URL.(is_logged_in()?'/views/private_rental.php':'/views/login.php'));exit;
