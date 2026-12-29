<?php
/** Session api: "ping" keeps the session open when the user asks for it. */
require __DIR__ . '/../includes/bootstrap.php';

$user = require_api_role();
if (!is_post() || !csrf_is_valid()) {
    json_response(['ok' => false, 'message' => 'This request is not allowed.'], 400);
}
json_response(['ok' => true, 'role' => $user['role'], 'secondsLeft' => SESSION_LIMIT]);
