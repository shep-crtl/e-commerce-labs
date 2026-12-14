<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of POST request method and CSRF validation.
 * - Exception handling cleanup for redirect flash messages.
 *
 * Independently developed:
 * - Administrator action routing and access control enforcement.
 * - Integration with AdminOperations business logic and dashboard redirects.
 */

require_once __DIR__.'/../core/core.php';
require_admin();
require_once __DIR__.'/../classes/AdminOperations.php';
if($_SERVER['REQUEST_METHOD']!=='POST'||!is_string($_POST['csrf_token']??null)||!verify_csrf_token($_POST['csrf_token'])){http_response_code(403);exit('Invalid request.');}
$allowedSections=['overview','routes','fares','schedules','bookings','availability','payments','reviews','enquiries'];
$sec=is_string($_POST['section']??null)&&in_array($_POST['section'],$allowedSections,true)?$_POST['section']:'overview';
$messages=['maintenance'=>'Bus period blocked successfully.','release_maintenance'=>'Blocked period released.','route'=>'Route added successfully.','toggle_route'=>'Route status updated.','fare'=>'Route fare updated.','schedule'=>'Scheduled trip created.','cancel_trip'=>'Unbooked trip cancelled and bus released.','review'=>'Payment review record updated.','enquiry'=>'Enquiry reply recorded and marked resolved.'];
$op=is_string($_POST['op']??null)?$_POST['op']:'';
try{(new AdminOperations())->change($_POST);set_flash('success',$messages[$op]??'Changes saved.');}catch(InvalidArgumentException $e){set_flash('error',$e->getMessage());}catch(Throwable $e){error_log($e->getMessage());set_flash('error','Operation could not be completed. Please try again.');}
header('Location: '.BASE_URL.'/views/admin/index.php?section='.$sec);exit;
