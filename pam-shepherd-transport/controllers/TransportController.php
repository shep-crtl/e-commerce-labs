<?php
require_once __DIR__ . '/../classes/TransportClass.php';
require_once __DIR__ . '/../classes/BookingClass.php';

function get_active_routes_ctr(): array {
    $t = new TransportClass();
    return $t->getActiveRoutes();
}

function get_upcoming_schedules_ctr(?int $routeId = null): array {
    $t = new TransportClass();
    return $t->getUpcomingSchedules($routeId);
}

function get_schedule_seat_map_ctr(int $scheduleId): array {
    $b = new BookingClass();
    $b->releaseExpiredHolds();

    $t = new TransportClass();
    $schedule = $t->getScheduleById($scheduleId);
    if (!$schedule || $schedule['status'] !== 'scheduled') {
        return ['success' => false, 'error' => 'Selected departure schedule was not found.'];
    }

    $prices = $t->getRouteClassPrices((int)$schedule['route_id']);
    $seats = $t->getSeatMapForSchedule($scheduleId);
    $holdMinutes = $b->getHoldMinutes();

    return [
        'success'      => true,
        'schedule'     => $schedule,
        'classes'      => $prices,
        'seats'        => $seats,
        'hold_minutes' => $holdMinutes
    ];
}
?>