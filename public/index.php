<?php
declare(strict_types=1);

// Built-in PHP server (php -S ... public/index.php): let it serve real static files itself.
if (PHP_SAPI === 'cli-server') {
    $requested = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $file = realpath(__DIR__ . $requested);
    if ($file !== false
        && str_starts_with($file, __DIR__ . DIRECTORY_SEPARATOR)
        && is_file($file)
        && strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'php') {
        return false;
    }
}

require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/routes.php';
require __DIR__ . '/../src/fusion.php';
require __DIR__ . '/../src/mailer.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = request_path();

if ($path === '/api' || str_starts_with($path, '/api/')) {
    start_session();
    dispatch_api($method, $path);
    json_response(['error' => 'Not found.'], 404);
}

if (in_array($method, ['GET', 'HEAD'], true)) {
    send_index_html();
    exit;
}

http_response_code(404);
