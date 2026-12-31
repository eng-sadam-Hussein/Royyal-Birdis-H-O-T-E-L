<?php
/**
 * Booking rules: dates, free rooms, price and safe saving.
 */

/** Check the dates and the number of guests. */
function validate_booking(string $check_in, string $check_out, string $guests, bool $allow_past = false): array
{
    $errors = [];
    $from = parse_date($check_in);
    $to = parse_date($check_out);
    $today = new DateTimeImmutable('today');
    if (!$from) {
        $errors['check_in'] = 'Choose a check-in date.';
    } elseif (!$allow_past && $from < $today) {
        $errors['check_in'] = 'Check-in cannot be in the past.';
    } elseif ($from > $today->modify('+1 year')) {
        $errors['check_in'] = 'Bookings are possible up to one year ahead.';
    }
    if (!$to) {
        $errors['check_out'] = 'Choose a check-out date.';
    } elseif ($from && $to <= $from) {
        $errors['check_out'] = 'Check-out must be after check-in.';
    } elseif ($from && count_nights($check_in, $check_out) > 30) {
        $errors['check_out'] = 'One booking can be 30 nights at most.';
    }
    if (!ctype_digit($guests) || (int) $guests < 1) {
        $errors['number_of_guests'] = 'Enter the number of guests.';
    }
    return $errors;
}

/** Total nights = check-out date - check-in date. */
function count_nights(string $check_in, string $check_out): int
{
    return (int) (new DateTimeImmutable($check_in))->diff(new DateTimeImmutable($check_out))->days;
}

/** Pending and confirmed bookings block a room. The check-out day is free again. */
function room_is_free(int $room_id, string $check_in, string $check_out, int $except_booking = 0): bool
{
    return !query(
        "SELECT 1 FROM bookings WHERE room_id = ? AND id <> ? AND status IN ('Pending', 'Confirmed')
         AND check_in < ? AND check_out > ? LIMIT 1",
        [$room_id, $except_booking, $check_out, $check_in]
    )->fetchColumn();
}

/** A confirmed stay is completed by itself on the day after check-out. */
function complete_finished_stays(): void
{
    query("UPDATE bookings SET status = 'Completed', requested_check_out = NULL WHERE status = 'Confirmed' AND check_out < ?", [date('Y-m-d')]);
}

/**
 * Delete a room together with its finished and cancelled bookings.
 * A room with a pending or confirmed booking stays, because a guest counts on it.
 * The room row is locked, so nobody can book the room while it is deleted.
 * Returns an error text or null.
 */
function delete_room(int $id): ?string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $room = query('SELECT * FROM rooms WHERE id = ? FOR UPDATE', [$id])->fetch();
        $open = (int) query("SELECT COUNT(*) FROM bookings WHERE room_id = ? AND status IN ('Pending', 'Confirmed')", [$id])->fetchColumn();
        if (!$room || $open) {
            $pdo->rollBack();
            return $room
                ? 'Room ' . $room['room_number'] . ' has ' . $open . ' open booking(s), so it cannot be deleted now. Cancel or complete them first.'
                : 'The room was not found.';
        }
        query('DELETE FROM bookings WHERE room_id = ?', [$id]);
        query('DELETE FROM rooms WHERE id = ?', [$id]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
    foreach (['image', 'image_2', 'image_3', 'image_4', 'video'] as $field) {
        delete_upload($room[$field]);
    }
    return null;
}

/** Active rooms with a column "available" for the given dates (today when no dates are given). */
function find_rooms(array $filter = []): array
{
    $check_in = $filter['check_in'] ?? '';
    $check_out = $filter['check_out'] ?? '';
    if (!parse_date($check_in) || !parse_date($check_out) || $check_out <= $check_in) {
        $check_in = date('Y-m-d');
        $check_out = date('Y-m-d', strtotime('+1 day'));
    }
    $sql = "SELECT r.id, r.room_number, r.room_name, r.room_type, r.price_per_night, r.guest_capacity,
                   r.description, r.facilities, r.image, r.image_2, r.image_3, r.image_4, r.video,
                   NOT EXISTS (SELECT 1 FROM bookings b WHERE b.room_id = r.id AND b.status IN ('Pending', 'Confirmed')
                               AND b.check_in < ? AND b.check_out > ?) AS available
            FROM rooms r WHERE r.status = 'Active'";
    $params = [$check_out, $check_in];
    if (in_array($filter['type'] ?? '', ROOM_TYPES, true)) {
        $sql .= ' AND r.room_type = ?';
        $params[] = $filter['type'];
    }
    if (ctype_digit($filter['guests'] ?? '')) {
        $sql .= ' AND r.guest_capacity >= ?';
        $params[] = (int) $filter['guests'];
    }
    if (($filter['q'] ?? '') !== '') {
        $sql .= ' AND CONCAT_WS(\' \', r.room_number, r.room_name, r.room_type, r.description, r.facilities) LIKE ?';
        $params[] = '%' . addcslashes($filter['q'], '%_\\') . '%';
    }
    return query($sql . ' ORDER BY r.price_per_night, r.room_number', $params)->fetchAll();
}

/** Room data in the form that React and the api use. */
function room_for_browser(array $room): array
{
    return [
        'id' => (int) $room['id'],
        'number' => $room['room_number'],
        'name' => $room['room_name'],
        'type' => $room['room_type'],
        'price' => (float) $room['price_per_night'],
        'capacity' => (int) $room['guest_capacity'],
        'description' => $room['description'],
        'facilities' => array_values(array_filter(array_map('trim', explode(',', $room['facilities'])))),
        'image' => image_url($room['image']),
        'photos' => room_photos($room),
        'video' => room_video($room),
        'available' => (bool) $room['available'],
    ];
}

/**
 * Save a booking, new (id 0) or changed.
 * The room row is locked inside a transaction, so two people can never
 * book the same room for the same night, even in the same second.
 * Returns ['id' => number] or ['errors' => list].
 */
function save_booking(int $id, int $user_id, int $room_id, string $check_in, string $check_out, string $guests, array $open = ['Pending', 'Confirmed']): array
{
    $errors = validate_booking($check_in, $check_out, $guests, $id > 0);
    if ($errors) {
        return ['errors' => $errors];
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $room = query('SELECT * FROM rooms WHERE id = ? FOR UPDATE', [$room_id])->fetch();
        $old = $id ? query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$id])->fetch() : null;
        $same_room = $old && (int) $old['room_id'] === $room_id;
        if ($id && (!$old || !in_array($old['status'], $open, true))) {
            $errors['room_id'] = 'Only ' . strtolower(implode(' and ', $open)) . ' bookings can be changed.';
        } elseif (!$room || ($room['status'] !== 'Active' && !$same_room)) {
            $errors['room_id'] = 'This room cannot be booked at the moment.';
        } elseif ((int) $guests > (int) $room['guest_capacity']) {
            $errors['number_of_guests'] = 'This room is for ' . $room['guest_capacity'] . ' guest(s) at most.';
        } elseif (!room_is_free($room_id, $check_in, $check_out, $id)) {
            $errors['check_in'] = 'This room is already booked for these dates. Please choose other dates or another room.';
        }
        if ($errors) {
            $pdo->rollBack();
            return ['errors' => $errors];
        }

        // The price always comes from the database, never from the browser.
        // A changed booking keeps its agreed price while the room stays the same.
        $price = $same_room ? $old['price_per_night'] : $room['price_per_night'];
        $nights = count_nights($check_in, $check_out);
        $total = number_format($nights * (float) $price, 2, '.', '');

        if ($id) {
            query(
                'UPDATE bookings SET room_id = ?, check_in = ?, check_out = ?, number_of_guests = ?,
                 total_nights = ?, price_per_night = ?, total_price = ?, requested_check_out = IF(requested_check_out > ?, requested_check_out, NULL) WHERE id = ?',
                [$room_id, $check_in, $check_out, (int) $guests, $nights, $price, $total, $check_out, $id]
            );
        } else {
            $reference = 'RBH-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            query(
                'INSERT INTO bookings (booking_reference, user_id, room_id, check_in, check_out, number_of_guests,
                 total_nights, price_per_night, total_price) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$reference, $user_id, $room_id, $check_in, $check_out, (int) $guests, $nights, $price, $total]
            );
            $id = (int) $pdo->lastInsertId();
        }
        $pdo->commit();
        return ['id' => $id];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

/** A customer changes the dates of an own booking that is still pending. Returns a list of errors. */
function change_own_dates(int $id, int $user_id, string $check_in, string $check_out, string $guests): array
{
    $booking = find_booking($id);
    if (!$booking || (int) $booking['user_id'] !== $user_id) {
        return ['The booking was not found.'];
    }
    // validate_booking() is called here too, because a customer cannot choose a day in the past.
    return validate_booking($check_in, $check_out, $guests)
        ?: save_booking($id, $user_id, (int) $booking['room_id'], $check_in, $check_out, $guests, ['Pending'])['errors'] ?? [];
}

/**
 * A customer with a confirmed booking asks to stay longer. The booking itself does not change
 * until the hotel approves, so the customer never loses the confirmed days.
 */
function ask_to_stay_longer(int $id, int $user_id, string $check_out): ?string
{
    $booking = find_booking($id);
    if (!$booking || (int) $booking['user_id'] !== $user_id) {
        return 'The booking was not found.';
    }
    if ($booking['status'] !== 'Confirmed' || $booking['check_out'] < date('Y-m-d')) {
        return 'Only a confirmed stay that is not over can be extended.';
    }
    $errors = validate_booking($booking['check_in'], $check_out, (string) $booking['number_of_guests'], true);
    if ($errors) {
        return implode(' ', $errors);
    }
    if ($check_out <= $booking['check_out']) {
        return 'Choose a day after ' . show_date($booking['check_out']) . '.';
    }
    if (!room_is_free((int) $booking['room_id'], $booking['check_out'], $check_out, $id)) {
        return 'Another guest has this room on these days. Please choose an earlier day or write to the hotel.';
    }
    query("UPDATE bookings SET requested_check_out = ? WHERE id = ? AND status = 'Confirmed'", [$check_out, $id]);
    return null;
}

/** The hotel approves or declines the extra nights. Returns an error text or null. */
function answer_longer_stay(int $id, bool $approve): ?string
{
    $booking = find_booking($id);
    if (!$booking || !$booking['requested_check_out']) {
        return 'This booking has no request for more nights.';
    }
    if (!$approve) {
        query('UPDATE bookings SET requested_check_out = NULL WHERE id = ?', [$id]);
        return null;
    }
    // The room is checked again and the new price is calculated by the same function as every booking.
    $result = save_booking($id, (int) $booking['user_id'], (int) $booking['room_id'], $booking['check_in'], $booking['requested_check_out'], (string) $booking['number_of_guests'], ['Confirmed']);
    return isset($result['errors']) ? implode(' ', $result['errors']) : null;
}

/** Everything that waits for a decision of the hotel: new bookings and requests for more nights. */
function waiting_bookings(): array
{
    return query(
        "SELECT b.*, CONCAT(u.first_name, ' ', u.last_name) AS customer_name, u.phone AS customer_phone, r.room_name, r.room_number
         FROM bookings b JOIN users u ON u.id = b.user_id JOIN rooms r ON r.id = b.room_id
         WHERE b.status = 'Pending' OR b.requested_check_out IS NOT NULL ORDER BY b.check_in, b.id LIMIT 20"
    )->fetchAll();
}

/** The latest bookings of one customer ("user_id") or one room ("room_id"), or of everybody. */
function booking_history(string $column = '', int $id = 0, int $limit = 8): array
{
    $where = in_array($column, ['user_id', 'room_id'], true) ? "WHERE b.$column = ?" : '';
    return query(
        "SELECT b.id, b.booking_reference, b.check_in, b.check_out, b.total_price, b.status,
                CONCAT(u.first_name, ' ', u.last_name) AS customer_name, r.room_name
         FROM bookings b JOIN users u ON u.id = b.user_id JOIN rooms r ON r.id = b.room_id
         $where ORDER BY b.created_at DESC, b.id DESC LIMIT $limit",
        $where ? [$id] : []
    )->fetchAll();
}

/** One booking together with its customer and room. */
function find_booking(int $id): ?array
{
    return query(
        "SELECT b.*, CONCAT(u.first_name, ' ', u.last_name) AS customer_name, u.email AS customer_email,
                u.phone AS customer_phone, r.room_name, r.room_number, r.room_type
         FROM bookings b JOIN users u ON u.id = b.user_id JOIN rooms r ON r.id = b.room_id WHERE b.id = ?",
        [$id]
    )->fetch() ?: null;
}

/**
 * Change the status when the step is allowed.
 * Returns an error text, or null when the status was changed.
 */
function change_booking_status(int $id, string $new_status, int $only_user_id = 0): ?string
{
    $allowed_from = [
        'Confirmed' => ['Pending'],
        'Cancelled' => $only_user_id ? ['Pending'] : ['Pending', 'Confirmed'],
        'Completed' => ['Confirmed'],
    ];
    $booking = find_booking($id);
    if (!$booking || ($only_user_id && (int) $booking['user_id'] !== $only_user_id)) {
        return 'The booking was not found.';
    }
    if (!in_array($booking['status'], $allowed_from[$new_status] ?? [], true)) {
        return 'A ' . strtolower($booking['status']) . ' booking cannot be changed to ' . strtolower($new_status) . '.';
    }
    if ($new_status === 'Completed' && $booking['check_in'] > date('Y-m-d')) {
        return 'This stay has not started yet, so it cannot be completed.';
    }
    if ($new_status === 'Confirmed' && $booking['check_out'] <= date('Y-m-d')) {
        return 'The dates of this booking are over, so it cannot be approved. Reject it or change the dates.';
    }
    // The old status is part of the condition: a second click changes nothing.
    $changed = query(
        'UPDATE bookings SET status = ?, requested_check_out = NULL WHERE id = ? AND status = ?',
        [$new_status, $id, $booking['status']]
    )->rowCount();
    return $changed ? null : 'The booking was changed by someone else. Please check it again.';
}
