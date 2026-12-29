<?php
/**
 * Creates the accounts of the hotel team with a temporary password.
 *   php backend/scripts/create_admin.php                  user "admin", full access; shows the password once
 *   php backend/scripts/create_admin.php --staff          user "reception", staff access
 *   php backend/scripts/create_admin.php C:\login.txt     writes the login to a private file instead
 *   php backend/scripts/create_admin.php --reset [file]   gives an existing user a new temporary password
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../includes/bootstrap.php';

$arguments = array_slice($argv, 1);
$reset = in_array('--reset', $arguments, true);
$staff = in_array('--staff', $arguments, true);
$file = array_values(array_diff($arguments, ['--reset', '--staff']))[0] ?? null;
[$username, $role, $last_name, $email] = $staff
    ? ['reception', 'Staff', 'Reception', 'reception@example.com']
    : ['admin', 'Admin', 'Administrator', config('hotel_email')];
$exists = query('SELECT id FROM users WHERE username = ?', [$username])->fetchColumn();

if ($exists && !$reset) {
    exit("The user \"$username\" already exists. Use --reset for a new temporary password.\n");
}

// 16 characters without letters that look the same (0 and O, 1 and l)
$letters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$password = 'R7';
for ($i = 0; $i < 14; $i++) {
    $password .= $letters[random_int(0, strlen($letters) - 1)];
}
$hash = password_hash($password, PASSWORD_DEFAULT);

if ($exists) {
    query("UPDATE users SET password_hash = ?, must_change_password = 1, status = 'Active', remember_token_hash = NULL WHERE id = ?", [$hash, $exists]);
} else {
    query(
        "INSERT INTO users (first_name, last_name, sex, username, password_hash, phone, email, role, status, must_change_password)
         VALUES ('Royyal Birdis Hotel', ?, 'Male', ?, ?, '+252619818501', ?, ?, 'Active', 1)",
        [$last_name, $username, $hash, $email, $role]
    );
}
$text = "Royyal Birdis Hotel - $role\nPage:     " . config('app_url') . "/admin/login.php\nUsername: $username\nPassword: $password\n"
      . "This password is temporary. The website asks for a new one after the first login.\n";
if ($file) {
    file_put_contents($file, str_replace("\n", "\r\n", $text));
    echo "The account is ready. The login is in: $file\n";
} else {
    echo $text;
}
