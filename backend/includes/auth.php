<?php
/**
 * Login, Remember Me, logout and access control.
 */

/** The logged-in user, read from the database on every request. */
function current_user(bool $reload = false): ?array
{
    static $user = false;
    if ($reload) {
        $user = false;
    }
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (isset($_SESSION['user_id'])) {
        $row = query('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch();
        // A changed password or a stopped account ends every open session.
        if ($row && $row['status'] === 'Active' && password_mark($row) === ($_SESSION['password_mark'] ?? '')) {
            $user = $row;
            $_SESSION['role'] = $row['role'];
        } else {
            $GLOBALS['account_inactive'] = $row && $row['status'] !== 'Active';
            destroy_session();
            session_start();
            session_regenerate_id(true);
            $_SESSION = ['started' => true];
        }
    }
    return $user;
}

/** Short mark of the password hash, only to notice that the password was changed. */
function password_mark(array $user): string
{
    return substr(hash('sha256', $user['password_hash']), 0, 16);
}

/** Save the user in the session after a correct login. */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['started'] = true;
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['password_mark'] = password_mark($user);
    $_SESSION['last_activity'] = time();
    unset($_SESSION['csrf']);
    current_user(true);
}

/** Create a Remember Me cookie. The database keeps only a hash of its value. */
function create_remember_cookie(int $user_id): void
{
    $token = bin2hex(random_bytes(32));
    $expires = time() + REMEMBER_DAYS * 86400;
    query(
        'UPDATE users SET remember_token_hash = ?, remember_token_expires_at = ? WHERE id = ?',
        [hash('sha256', $token), date('Y-m-d H:i:s', $expires), $user_id]
    );
    setcookie(REMEMBER_COOKIE, $token, cookie_settings($expires));
}

/**
 * A returning visitor who closed the browser is logged in by the cookie.
 * It never opens a session that expired after five minutes (see session.php).
 */
function login_with_remember_cookie(): void
{
    $token = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (isset($_SESSION['user_id']) || !is_string($token) || $token === '' || !empty($GLOBALS['session_expired'])) {
        return;
    }
    $user = query(
        "SELECT * FROM users WHERE remember_token_hash = ? AND remember_token_expires_at > ? AND status = 'Active'",
        [hash('sha256', $token), date('Y-m-d H:i:s')]
    )->fetch();
    if (!$user) {
        forget_remember_token();
        return;
    }
    login_user($user);
    create_remember_cookie((int) $user['id']); // a new value after each use
}

/**
 * Check username and password.
 * Returns ['user' => row] or ['error' => text].
 */
function attempt_login(string $username, string $password): array
{
    $user_key = 'login|' . client_ip() . '|' . mb_strtolower($username);
    $ip_key = 'login|' . client_ip();
    if (too_many_attempts($user_key, 5, 900) || too_many_attempts($ip_key, 40, 900)) {
        return ['error' => 'Too many wrong attempts. Please wait 15 minutes and try again.'];
    }
    $user = query('SELECT * FROM users WHERE username = ?', [$username])->fetch();
    // An unknown username takes the same time as a wrong password.
    $hash = $user['password_hash'] ?? '$2y$10$Vx0n0bXc0u6mZt8m4y1s7e0vQm8f0o8m0l3nQpQx2uYk6sJ1rS7rW';
    if (!password_verify($password, $hash) || !$user) {
        add_attempt($user_key);
        add_attempt($ip_key);
        return ['error' => 'The username or the password is not correct.'];
    }
    if ($user['status'] !== 'Active') {
        return ['error' => 'Your account is not active. Please contact the hotel.'];
    }
    clear_attempts($user_key);
    return ['user' => $user];
}

/** Save a new password and end all remembered logins and reset links. */
function save_password(int $user_id, string $password): void
{
    query(
        'UPDATE users SET password_hash = ?, must_change_password = 0, remember_token_hash = NULL,
         remember_token_expires_at = NULL, password_reset_token_hash = NULL, password_reset_expires_at = NULL WHERE id = ?',
        [password_hash($password, PASSWORD_DEFAULT), $user_id]
    );
}

/** Page where each role starts. */
function home_of(array $user): string
{
    return is_team($user) ? 'admin/index.php' : 'customer/index.php';
}

/** The hotel team: administrators (full access) and staff (bookings, and rooms to read). */
function is_team(?array $user): bool
{
    return $user !== null && in_array($user['role'], ['Admin', 'Staff'], true);
}

function is_admin(?array $user): bool
{
    return $user !== null && $user['role'] === 'Admin';
}

/** Customers and the hotel team have separate login pages. */
function login_page_of(?array $user): string
{
    return is_team($user) ? 'admin/login.php' : 'login.php';
}

/**
 * Stop visitors who are not logged in or who have another role.
 * require_role('Admin') is for administrators only, require_role('Admin', 'Staff') for the whole team.
 */
function require_role(string ...$roles): array
{
    header('Cache-Control: no-store');
    $user = current_user();
    if (!$user) {
        $login = $roles && !in_array('Customer', $roles, true) ? 'admin/login.php' : 'login.php';
        if (!empty($GLOBALS['session_expired'])) {
            redirect($login . '?expired=1');
        }
        redirect($login . (!empty($GLOBALS['account_inactive']) ? '?inactive=1' : '?required=1'));
    }
    if ($user['must_change_password']) {
        redirect('login.php?change=1');
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        flash('error', 'You do not have permission to open that page.');
        redirect(home_of($user));
    }
    return $user;
}

/** The same check for the JSON api. */
function require_api_role(string ...$roles): array
{
    $user = current_user();
    if (!$user) {
        $expired = !empty($GLOBALS['session_expired']);
        json_response(['ok' => false, 'expired' => $expired, 'message' => $expired ? EXPIRED_TEXT : 'Please log in first.'], 401);
    }
    if (($roles && !in_array($user['role'], $roles, true)) || $user['must_change_password']) {
        json_response(['ok' => false, 'message' => 'You do not have permission.'], 403);
    }
    return $user;
}
