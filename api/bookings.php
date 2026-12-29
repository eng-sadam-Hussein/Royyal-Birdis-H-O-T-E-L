<?php
/** Bookings of the logged-in customer: GET = list, POST = new booking. */
require __DIR__ . '/../includes/bootstrap.php';

$user = require_api_role('Customer');
if (!is_post()) {
    $rows = query(
        'SELECT b.booking_reference, r.room_name, b.check_in, b.check_out, b.total_nights, b.total_price, b.status
         FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.user_id = ? ORDER BY b.id DESC',
        [$user['id']]
    )->fetchAll();
    json_response(['ok' => true, 'bookings' => $rows]);
}
if (!csrf_is_valid()) {
    json_response(['ok' => false, 'message' => 'The form was too old. Please load the page again.'], 400);
}
// A price or total sent by the browser is ignored: save_booking() reads the price from the database.
$result = save_booking(0, (int) $user['id'], (int) post('room_id'), post('check_in'), post('check_out'), post('number_of_guests'));
if (isset($result['errors'])) {
    json_response(['ok' => false, 'errors' => $result['errors'], 'message' => implode(' ', $result['errors'])], 422);
}
send_booking_mail($result['id']);
$booking = find_booking($result['id']);
flash('success', 'Booking ' . $booking['booking_reference'] . ' was saved. The hotel will confirm it soon.');
json_response(['ok' => true, 'reference' => $booking['booking_reference'], 'total' => (float) $booking['total_price'], 'next' => url('customer/index.php')], 201);
