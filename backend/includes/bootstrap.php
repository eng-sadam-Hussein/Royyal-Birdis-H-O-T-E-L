<?php
/**
 * Loaded first by every page: settings, helpers, session and current user.
 */
date_default_timezone_set('Africa/Mogadishu');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

$project_root = dirname(__DIR__);
if (!is_dir($project_root . '/storage')) {
    @mkdir($project_root . '/storage', 0700, true);
}
ini_set('error_log', $project_root . '/storage/php-errors' . (getenv('RBH_ENV') === 'test' ? '-test' : '') . '.log');

require_once $project_root . '/config/connection.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/bookings.php';

// Show a friendly page instead of technical details when something breaks.
set_exception_handler(function (Throwable $error) {
    error_log(get_class($error) . ': ' . $error->getMessage() . ' in ' . $error->getFile() . ':' . $error->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Something went wrong. Please go back and try again.';
});

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
    start_session();
    login_with_remember_cookie();
}
