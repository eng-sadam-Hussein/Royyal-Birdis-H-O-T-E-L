<?php
/**
 * CSRF protection: every form carries a secret of the visitor's own session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_is_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

/** Stop a form that did not come from our own page. */
function check_csrf(string $back): void
{
    if (!csrf_is_valid()) {
        flash('error', !empty($GLOBALS['session_expired'])
            ? EXPIRED_TEXT
            : 'The form was too old or the file was too large. Please try again.');
        redirect($back);
    }
}
