<?php
/**
 * PHP sessions and the five-minute automatic expiry (coursework requirement 8).
 */
const SESSION_LIMIT = 300;              // seconds without activity
const REMEMBER_COOKIE = 'rbh_remember';
const REMEMBER_DAYS = 14;
const EXPIRED_TEXT = 'Your session has expired. Please log in again.';

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strpos((string) config('app_url'), 'https://') === 0;
}

/** Cookie settings: JavaScript cannot read our cookies and other sites cannot send them. */
function cookie_settings(int $expires): array
{
    return [
        'expires' => $expires,
        'path' => base_path() . '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $settings = cookie_settings(0);
    unset($settings['expires']);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', '1440');
    session_name('RBHSESSID');
    session_set_cookie_params($settings);

    $browser_had_session = isset($_COOKIE['RBHSESSID']);
    session_start();

    // The browser still knows a session that the server already threw away.
    // That is also an expired session, so Remember Me must not open it again.
    if ($browser_had_session && empty($_SESSION['started']) && isset($_COOKIE[REMEMBER_COOKIE])) {
        forget_remember_token();
        $GLOBALS['session_expired'] = true;
    }
    $_SESSION['started'] = true;

    // Five minutes without a request: everything is destroyed.
    if (isset($_SESSION['user_id'])) {
        if (time() - (int) ($_SESSION['last_activity'] ?? 0) > SESSION_LIMIT) {
            destroy_session();
            session_start();
            $_SESSION = ['started' => true];
            session_regenerate_id(true);
            $GLOBALS['session_expired'] = true;
        } else {
            $_SESSION['last_activity'] = time();
        }
    }
}

/** Remove the Remember Me token from the database and the cookie from the browser. */
function forget_remember_token(): void
{
    $token = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (is_string($token) && $token !== '') {
        query(
            'UPDATE users SET remember_token_hash = NULL, remember_token_expires_at = NULL WHERE remember_token_hash = ?',
            [hash('sha256', $token)]
        );
    }
    setcookie(REMEMBER_COOKIE, '', cookie_settings(time() - 3600));
    unset($_COOKIE[REMEMBER_COOKIE]);
}

/** Clear the session variables, the session itself and all authentication cookies. */
function destroy_session(): void
{
    if (isset($_SESSION['user_id'])) {
        query(
            'UPDATE users SET remember_token_hash = NULL, remember_token_expires_at = NULL WHERE id = ?',
            [$_SESSION['user_id']]
        );
    }
    forget_remember_token();
    $_SESSION = [];
    setcookie(session_name(), '', cookie_settings(time() - 3600));
    session_destroy();
}
