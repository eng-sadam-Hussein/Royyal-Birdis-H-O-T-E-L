<?php
/** Profile of the logged-in user. Password hashes and tokens are never sent. */
require __DIR__ . '/../includes/bootstrap.php';

$user = require_api_role();
$fields = ['id', 'first_name', 'last_name', 'sex', 'username', 'phone', 'email', 'role', 'status'];
json_response(['ok' => true, 'user' => array_intersect_key($user, array_flip($fields))]);
