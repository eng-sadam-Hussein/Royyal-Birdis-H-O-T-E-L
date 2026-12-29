<?php
/** Public list of active rooms with their availability. */
require __DIR__ . '/../includes/bootstrap.php';

$filter = ['check_in' => get('check_in'), 'check_out' => get('check_out'), 'type' => get('type'), 'guests' => get('guests'), 'q' => get('q')];
if ($filter['check_in'] !== '' && $filter['check_out'] !== '') {
    $errors = validate_booking($filter['check_in'], $filter['check_out'], '1');
    if ($errors) {
        json_response(['ok' => false, 'message' => implode(' ', $errors), 'errors' => $errors], 422);
    }
}
json_response(['ok' => true, 'rooms' => array_map('room_for_browser', find_rooms($filter))]);
