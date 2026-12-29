<?php
/**
 * Small copy of the rules in .htaccess for the web server of PHP, which the tests use.
 *   php -S 127.0.0.1:8096 backend/tests/router.php
 */
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$backend = dirname(__DIR__);
$types = ['css' => 'text/css', 'js' => 'text/javascript', 'svg' => 'image/svg+xml', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'mp4' => 'video/mp4', 'woff2' => 'font/woff2'];

if (in_array($path, ['/', '/admin/', '/customer/'], true)) {
    $path .= 'index.php';
}
if (preg_match('#^/(assets|uploads)/[A-Za-z0-9_./-]+\.(\w+)$#', $path, $match) && !str_contains($path, '..')) {
    $file = ($match[1] === 'assets' ? dirname($backend) . '/frontend' : $backend) . $path;
    if (isset($types[$match[2]]) && is_file($file)) {
        header('Content-Type: ' . $types[$match[2]]);
        readfile($file);
        return;
    }
} elseif (preg_match('#^/((index|rooms|contact|login|register|logout)|(admin|customer|api)/[a-z]+)\.php$#', $path) && is_file($backend . $path)) {
    $_SERVER['SCRIPT_NAME'] = '/backend' . $path;
    require $backend . $path;
    return;
}
http_response_code(404);
echo 'Not found';
