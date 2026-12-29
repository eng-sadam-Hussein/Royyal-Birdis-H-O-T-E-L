<?php
/** Number of new contact messages, for administrators. */
require __DIR__ . '/../includes/bootstrap.php';

require_api_role('Admin');
json_response(['ok' => true, 'new' => (int) query("SELECT COUNT(*) FROM messages WHERE status = 'New'")->fetchColumn()]);
