<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 *
 * AI-assisted sections:
 * - Code review of JSON response headers and cache-control directives.
 *
 * Independently developed:
 * - Public AJAX endpoint for live seat availability queries.
 * - Schedule ID validation and TransportController integration.
 */

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/TransportController.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$scheduleId = isset($_GET['schedule_id']) ? (int)$_GET['schedule_id'] : 0;
if ($scheduleId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid schedule selected.']);
    exit;
}

$data = get_schedule_seat_map_ctr($scheduleId);
echo json_encode($data);
exit;
?>