<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of POST and CSRF guard conditions.
 *
 * Independently developed:
 * - Customer private bus rental request submission handler.
 * - Integration with RentalClass and user feedback redirects.
 */

require_once __DIR__.'/../core/core.php'; require_login();
require_once __DIR__.'/../classes/RentalClass.php';
if($_SERVER['REQUEST_METHOD']!=='POST'||!is_string($_POST['csrf_token']??null)||!verify_csrf_token($_POST['csrf_token'])||is_admin()){http_response_code(403);exit('Request denied.');}
try{$ref=(new RentalClass())->request((int)$_SESSION['user_id'],$_POST);set_flash('success','Rental request '.$ref.' submitted for review. No payment is due yet.');}catch(InvalidArgumentException $e){set_flash('error',$e->getMessage());}catch(Throwable $e){error_log($e->getMessage());set_flash('error','Unable to submit rental request. Please try again.');}
header('Location: '.BASE_URL.'/views/private_rental.php');exit;
