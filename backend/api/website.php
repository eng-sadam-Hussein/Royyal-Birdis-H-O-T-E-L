<?php
/** Public website texts from the database. */
require __DIR__ . '/../includes/bootstrap.php';

$texts = [];
foreach (query("SELECT page_name, content_key, content_value FROM website_content WHERE status = 'Active' ORDER BY sort_order") as $row) {
    $texts[$row['page_name']][$row['content_key']] = $row['content_value'];
}
json_response(['ok' => true, 'content' => $texts]);
