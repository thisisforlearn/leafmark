<?php
// Router for PHP built-in server: php -S 0.0.0.0:8080 -t public server.php
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . '/public' . $uri;
if ($uri !== '/' && is_file($file)) {
    return false;
}
require __DIR__ . '/public/index.php';
