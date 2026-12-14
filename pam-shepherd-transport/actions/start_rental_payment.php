<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of role restriction preventing admin checkout submission.
 *
 * Independently developed:
 * - Authenticated private rental payment initiation endpoint.
 * - CSRF verification and RentalPaymentClass checkout integration.
 */

require_once __DIR__.'/../core/core.php';require_login();require_once __DIR__.'/../classes/RentalPaymentClass.php';
if(is_admin()||$_SERVER['REQUEST_METHOD']!=='POST'||!is_string($_POST['csrf_token']??null)||!verify_csrf_token($_POST['csrf_token'])){http_response_code(403);exit('Invalid request.');}
try{header('Location: '.(new RentalPaymentClass())->start((int)($_POST['rental_id']??0),(int)$_SESSION['user_id']));exit;}catch(Throwable $e){error_log($e->getMessage());set_flash('error','Rental checkout unavailable. Contact support if charged.');header('Location: '.BASE_URL.'/views/private_rental.php');exit;}
