<?php
/**
 * Small helper functions used on every page.
 */

/** Escape text before it is printed in HTML (protection against XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Folder of the project in the address, for example "/royyal-birdis-hotel". */
function base_path(): string
{
    $folder = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $folder = preg_replace('#(/backend)?(/(admin|customer|api))?$#', '', $folder);
    return rtrim($folder, '/');
}

/** Build a link inside the project. */
function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

/** Place of a file on the disk: "assets/..." is in frontend, "uploads/..." is in backend. */
function project_file(string $path): string
{
    $backend = dirname(__DIR__);
    return (strpos($path, 'assets/') === 0 ? dirname($backend) . '/frontend' : $backend) . '/' . $path;
}

/** Link to a css or js file. The file time is added so that browsers load new versions. */
function asset(string $path): string
{
    $file = project_file($path);
    return url($path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** Link to a picture, or to the placeholder when the picture is missing. */
function image_url(?string $path): string
{
    if ($path && is_file(project_file($path))) {
        return url($path);
    }
    return url('assets/images/placeholder.svg');
}

/** Links to the pictures of a room, at most four. Missing files are left out. */
function room_photos(array $room): array
{
    $paths = array_filter([$room['image'], $room['image_2'], $room['image_3'], $room['image_4']], fn ($path) => $path && is_file(project_file($path)));
    return $paths ? array_map('url', array_values($paths)) : [image_url(null)];
}

/** Link to the short video of a room, or null. */
function room_video(array $room): ?string
{
    return $room['video'] && is_file(project_file($room['video'])) ? url($room['video']) : null;
}

/** "4 photos, 1 video" on the room cards. */
function media_count(array $room): string
{
    $photos = count(room_photos($room));
    return $photos . ($photos === 1 ? ' photo' : ' photos') . (room_video($room) ? ', 1 video' : '');
}

/** Go to another page of this project and stop. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Remember a message and show it on the next page. */
function flash(string $type, string $text): void
{
    $_SESSION['flash'][] = ['type' => $type, 'text' => $text];
}

/** Return the waiting messages and forget them. */
function take_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Read one text value of a form without spaces around it. */
function post(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

/** Read one text value of the address. */
function get(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function money($amount): string
{
    return '$' . number_format((float) $amount, 2);
}

function show_date(string $date): string
{
    return date('d M Y', strtotime($date));
}

/** Text of website_content. All texts are read once per request. */
function content(string $page, string $key, string $default = ''): string
{
    static $texts = null;
    if ($texts === null) {
        $texts = [];
        $rows = query("SELECT page_name, content_key, content_value FROM website_content WHERE status = 'Active'");
        foreach ($rows as $row) {
            $texts[$row['page_name']][$row['content_key']] = $row['content_value'];
        }
    }
    return $texts[$page][$key] ?? $default;
}

/** One icon of frontend/assets/images/icons.svg. */
function icon(string $name): string
{
    return '<svg class="icon" aria-hidden="true"><use href="' . asset('assets/images/icons.svg') . '#' . e($name) . '"></use></svg>';
}

/** Choose an icon that fits the text of a facility. The administrator writes these texts. */
function facility_icon(string $text): string
{
    $words = ['wi-?fi|internet' => 'wifi', 'park' => 'car', 'breakfast|coffee|tea' => 'coffee', 'clean|laundry' => 'sparkles',
              'secur|safe|guard' => 'shield', 'reception|service' => 'bell', 'pool|swim|beach' => 'waves', 'restaurant|food|dinner|lunch' => 'utensils',
              'gym|fitness|sport' => 'dumbbell', 'air condition|cool' => 'wind', 'tv|television' => 'tv'];
    foreach ($words as $pattern => $name) {
        if (preg_match('/' . $pattern . '/i', $text)) {
            return icon($name);
        }
    }
    return icon('check');
}

/** Print an <option> list for a select box. */
function options(array $values, string $selected): string
{
    $html = '';
    foreach ($values as $value) {
        $mark = (string) $value === $selected ? ' selected' : '';
        $html .= '<option' . $mark . '>' . e($value) . '</option>';
    }
    return $html;
}

/** Print the error of one form field. */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field])
        ? '<small class="field-error" role="alert">' . e($errors[$field]) . '</small>'
        : '';
}

/** Coloured label for a status. */
function badge(string $status): string
{
    return '<span class="badge badge-' . strtolower(str_replace(' ', '-', $status)) . '">' . e($status) . '</span>';
}

/** Send JSON and stop (used in the api folder). */
function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/**
 * Limit how often something can be tried, for example a wrong password.
 * The attempts are kept in small files, so no extra database table is needed.
 */
function throttle_file(string $key): string
{
    $folder = dirname(__DIR__) . '/storage/throttle' . (config('app_env') === 'test' ? '-test' : '');
    if (!is_dir($folder)) {
        @mkdir($folder, 0700, true);
    }
    return $folder . '/' . hash('sha256', config('db_name') . '|' . $key) . '.json';
}

/** True when the limit has been reached within the last $seconds. */
function too_many_attempts(string $key, int $limit, int $seconds): bool
{
    $times = json_decode((string) @file_get_contents(throttle_file($key)), true) ?: [];
    $recent = array_filter($times, fn ($time) => $time > time() - $seconds);
    return count($recent) >= $limit;
}

function add_attempt(string $key): void
{
    $handle = @fopen(throttle_file($key), 'c+');
    if (!$handle) {
        return;
    }
    flock($handle, LOCK_EX);
    $times = json_decode((string) stream_get_contents($handle), true) ?: [];
    $times[] = time();
    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode(array_slice($times, -100)));
    fclose($handle);
}

function clear_attempts(string $key): void
{
    @unlink(throttle_file($key));
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? 'unknown';
}

/**
 * Read one page of a list. $sql starts with FROM.
 * Returns the rows and the links to the other pages.
 */
function paginate(string $columns, string $sql, array $params, string $order, int $per_page = 15): array
{
    $total = (int) query("SELECT COUNT(*) $sql", $params)->fetchColumn();
    $pages = max(1, (int) ceil($total / $per_page));
    $current = min($pages, max(1, (int) get('p', '1')));
    $offset = ($current - 1) * $per_page;
    $rows = query("SELECT $columns $sql ORDER BY $order LIMIT $per_page OFFSET $offset", $params)->fetchAll();
    $links = '';
    if ($pages > 1) {
        for ($number = 1; $number <= $pages; $number++) {
            $address = '?' . http_build_query(['p' => $number] + $_GET);
            $links .= '<a href="' . e($address) . '"' . ($number === $current ? ' class="active"' : '') . '>' . $number . '</a>';
        }
        $links = '<nav class="pages" aria-label="Pages">' . $links . '</nav>';
    }
    return ['rows' => $rows, 'total' => $total, 'links' => $links];
}

/** A small form with one button, for example "Confirm" or "Delete". */
function action_button(string $action, int $id, string $label, string $class = '', string $question = '', string $page = '', string $back = ''): string
{
    return '<form method="post" class="action-form"' . ($page ? ' action="' . e(url($page)) . '"' : '') . ($question ? ' data-confirm="' . e($question) . '"' : '') . '>' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">' . ($back ? '<input type="hidden" name="back" value="' . e($back) . '">' : '')
        . '<button class="link-button ' . e($class) . '">' . e($label) . '</button></form>';
}

/** Search text for LIKE. */
function like(string $text): string
{
    return '%' . addcslashes($text, '%_\\') . '%';
}
