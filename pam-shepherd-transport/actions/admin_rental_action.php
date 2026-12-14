<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of integer ID filter validation.
 * - Error logging structure for unexpected exceptions.
 *
 * Independently developed:
 * - Admin-only private rental approval and quoting action handler.
 * - CSRF verification, controller invocation, and flash feedback flow.
 */

require_once __DIR__.'/../core/core.php'; require_admin();
require_once __DIR__.'/../classes/RentalClass.php';
if($_SERVER['REQUEST_METHOD']!=='POST'||!is_string($_POST['csrf_token']??null)||!verify_csrf_token($_POST['csrf_token'])){http_response_code(403);exit('Request denied.');}
try {
    $id=filter_var($_POST['rental_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$id) throw new InvalidArgumentException('Invalid rental.');
    (new RentalClass())->adminDecision($id,$_POST);
    $dec=$_POST['decision']??'';
    $msgs=['quote'=>'Quotation issued and bus reserved for 24 hours (or until rental start).','reject'=>'Rental request rejected.','cancel'=>'Unpaid quotation cancelled and bus dates released.','complete'=>'Private rental marked as completed.'];
    set_flash('success',$msgs[$dec]??'Rental decision saved.');
} catch(InvalidArgumentException $e){set_flash('error',$e->getMessage());} catch(Throwable $e){error_log($e->getMessage());set_flash('error','Unable to save rental decision.');}
$filter=is_string($_POST['filter']??null)&&in_array($_POST['filter'],['all','pending_review','quoted_awaiting_payment','confirmed_paid','completed','closed'],true)?$_POST['filter']:'all';
header('Location: '.BASE_URL.'/views/admin/rentals.php'.($filter!=='all'?'?status='.$filter:''));exit;
