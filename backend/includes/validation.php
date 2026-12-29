<?php
/**
 * Server-side validation. The browser checks the forms too, but only these checks count.
 * Each function returns a list of errors: ['field' => 'text']. An empty list means correct.
 */
const ROOM_TYPES = ['Single Room', 'Double Room', 'Deluxe Room', 'VIP Suite'];
const ROOM_STATUSES = ['Active', 'Inactive', 'Maintenance'];
const BOOKING_STATUSES = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];
const USER_ROLES = ['Admin', 'Staff', 'Customer'];
const USER_STATUSES = ['Active', 'Not Active'];
const SEXES = ['Male', 'Female'];

function is_name(string $value): bool
{
    return mb_strlen($value) <= 50 && preg_match("/^[\p{L}][\p{L}\p{M} .'\-]+$/u", $value) === 1;
}

function is_email_address(string $value): bool
{
    return strlen($value) <= 120 && filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
}

function password_error(string $password): ?string
{
    if (strlen($password) < 8 || strlen($password) > 72) {
        return 'Use 8 to 72 characters.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Use at least one letter and one number.';
    }
    return null;
}

/** Is another user already using this username or email? */
function user_value_exists(string $column, string $value, int $except_id = 0): bool
{
    $column = $column === 'email' ? 'email' : 'username';
    return (bool) query("SELECT 1 FROM users WHERE $column = ? AND id <> ?", [$value, $except_id])->fetchColumn();
}

/** Names, sex, phone and email. Used by registration, profile and user management. */
function validate_person(array $data, int $user_id = 0): array
{
    $errors = [];
    foreach (['first_name' => 'first name', 'last_name' => 'last name'] as $field => $label) {
        if (!is_name($data[$field])) {
            $errors[$field] = "Enter a valid $label (2 to 50 letters).";
        }
    }
    if (!in_array($data['sex'], SEXES, true)) {
        $errors['sex'] = 'Choose Male or Female.';
    }
    if (!preg_match('/^\+?[0-9][0-9 \-]{6,18}$/', $data['phone'])) {
        $errors['phone'] = 'Enter a valid phone number, for example +252 61 1234567.';
    }
    if (!is_email_address($data['email'])) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (user_value_exists('email', $data['email'], $user_id)) {
        $errors['email'] = 'This email is already registered.';
    }
    return $errors;
}

function validate_username(string $username, int $user_id = 0): ?string
{
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_.]{2,29}$/', $username)) {
        return 'Use 3 to 30 letters, numbers, dots or underscores. Start with a letter.';
    }
    return user_value_exists('username', $username, $user_id) ? 'This username is already taken.' : null;
}

function validate_room(array $data, int $room_id = 0): array
{
    $errors = [];
    if (!preg_match('/^[A-Za-z0-9\-]{1,10}$/', $data['room_number'])) {
        $errors['room_number'] = 'Use 1 to 10 letters or numbers.';
    } elseif (query('SELECT 1 FROM rooms WHERE room_number = ? AND id <> ?', [$data['room_number'], $room_id])->fetchColumn()) {
        $errors['room_number'] = 'This room number already exists.';
    }
    if (mb_strlen($data['room_name']) < 2 || mb_strlen($data['room_name']) > 80) {
        $errors['room_name'] = 'Use 2 to 80 characters.';
    }
    if (!in_array($data['room_type'], ROOM_TYPES, true)) {
        $errors['room_type'] = 'Choose a room type.';
    }
    if (!preg_match('/^\d{1,6}(\.\d{1,2})?$/', $data['price_per_night']) || (float) $data['price_per_night'] <= 0) {
        $errors['price_per_night'] = 'Enter a price above 0, for example 40 or 40.50.';
    }
    if (!ctype_digit($data['guest_capacity']) || (int) $data['guest_capacity'] < 1 || (int) $data['guest_capacity'] > 10) {
        $errors['guest_capacity'] = 'Enter 1 to 10 guests.';
    }
    if (mb_strlen($data['description']) < 10 || mb_strlen($data['description']) > 1000) {
        $errors['description'] = 'Use 10 to 1000 characters.';
    }
    if (mb_strlen($data['facilities']) > 500) {
        $errors['facilities'] = 'Use at most 500 characters.';
    }
    if (!in_array($data['status'], ROOM_STATUSES, true)) {
        $errors['status'] = 'Choose a status.';
    }
    return $errors;
}

function validate_message(array $data): array
{
    $errors = [];
    if (!is_name($data['full_name'])) {
        $errors['full_name'] = 'Enter your full name.';
    }
    if (!is_email_address($data['email'])) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if (mb_strlen($data['subject']) < 3 || mb_strlen($data['subject']) > 150 || preg_match('/[\r\n]/', $data['subject'])) {
        $errors['subject'] = 'Use 3 to 150 characters.';
    }
    if (mb_strlen($data['message']) < 10 || mb_strlen($data['message']) > 2000) {
        $errors['message'] = 'Write 10 to 2000 characters.';
    }
    return $errors;
}

/** Turn "2027-01-05" into a date, or null when the date does not exist. */
function parse_date(string $value): ?DateTimeImmutable
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value ? $date : null;
}
