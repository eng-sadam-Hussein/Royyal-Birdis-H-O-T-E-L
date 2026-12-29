<?php
/**
 * Creates the first administrator with a temporary password.
 *   php scripts/create_admin.php                  shows the password once
 *   php scripts/create_admin.php C:\login.txt     writes it to a private file instead
 *   php scripts/create_admin.php --reset [file]   gives the user "admin" a new temporary password
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../includes/bootstrap.php';

$arguments = array_slice($argv, 1);
$reset = in_array('--reset', $arguments, true);
$file = array_values(array_diff($arguments, ['--reset']))[0] ?? null;
$exists = query("SELECT id FROM users WHERE username = 'admin'")->fetchColumn();

if ($exists && !$reset) {
    exit("The user \"admin\" already exists. Use --reset for a new temporary password.\n");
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
         VALUES ('Royyal Birdis Hotel', 'Administrator', 'Male', 'admin', ?, '+252 000000000', ?, 'Admin', 'Active', 1)",
        [$hash, config('hotel_email')]
    );
}
$text = "Royyal Birdis Hotel - administrator\nPage:     " . config('app_url') . "/login.php\nUsername: admin\nPassword: $password\n"
      . "This password is temporary. The website asks for a new one after the first login.\n";
if ($file) {
    file_put_contents($file, str_replace("\n", "\r\n", $text));
    echo "Administrator is ready. The login is in: $file\n";
} else {
    echo $text;
}
