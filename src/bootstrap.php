<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
const SESSION_LIFETIME = 28800; // 8 hours, same as the Node version
const MAX_BODY_BYTES = 1048576; // 1 MB, same as express.json limit

date_default_timezone_set('UTC');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

function load_env(string $file): void
{
    if (!is_file($file)) {
        return;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if (getenv($key) === false) {
            putenv("$key=$value");
        }
    }
}

function env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

load_env(APP_ROOT . '/.env');

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    if (str_starts_with(request_path(), '/api/')) {
        // In development, show the real cause (for example a wrong DB_PASSWORD) so it is easy to fix.
        $message = env('APP_ENV') === 'production'
            ? 'Server error. Check the server console.'
            : 'Server error: ' . $e->getMessage();
        json_response(['error' => $message], 500);
    }
    http_response_code(500);
    echo 'Server error.';
});

function start_session(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);
    session_name('itsm_sid');
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'secure' => env('APP_ENV') === 'production',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        env('DB_HOST', 'localhost'),
        (int) env('DB_PORT', '3306'),
        env('DB_NAME', 'itsm_ticketing')
    );
    try {
        $pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASSWORD', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        if (!is_file(APP_ROOT . '/.env')) {
            // Usually means .env was never created, or Windows saved it as ".env.txt".
            throw new RuntimeException('The .env file was not found in ' . APP_ROOT
                . '. Copy .env.example to .env in the project folder (on Windows, make sure it is not named .env.txt).', 0, $e);
        }
        throw $e;
    }
    // Store and read all datetimes in UTC, matching the Node version (timezone: 'Z').
    $pdo->exec("SET time_zone = '+00:00'");
    return $pdo;
}

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: no-referrer');
}

function json_response(array $data, int $status = 200): void
{
    send_security_headers();
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/** Request path without the app's base prefix, e.g. "/api/auth/login". */
function request_path(): string
{
    $path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
    $base = app_base();
    if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
        $path = substr($path, strlen($base)) ?: '/';
    }
    return $path;
}

/**
 * URL path prefix where the front controller is served, e.g. "/itsm/public" when the
 * app lives in an AMPPS sub-folder, or "" when it is served from the site root.
 */
function app_base(): string
{
    $script = str_replace(chr(92), '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($script), '/');
    return $dir === '.' ? '' : $dir;
}

function send_index_html(): void
{
    send_security_headers();
    header('Content-Type: text/html; charset=utf-8');
    $html = (string) file_get_contents(APP_ROOT . '/public/index.html');
    $base = app_base();
    $html = str_replace(
        ['__APP_BASE_HTML__', '__APP_BASE_JSON__', '__FUSION_AUTH_JS__'],
        [htmlspecialchars($base, ENT_QUOTES, 'UTF-8'), json_encode($base, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP), strtolower(env('FUSION_AUTH', 'false')) === 'true' ? 'true' : 'false'],
        $html
    );
    echo $html;
}

/** Parse the JSON body only when the client sent application/json (like express.json()). */
function json_input(): array
{
    $type = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    if (!str_contains($type, 'application/json')) {
        return [];
    }
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    if (strlen($raw) > MAX_BODY_BYTES) {
        json_response(['error' => 'Request body is too large.'], 413);
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/** Trimmed string value, or '' when missing or not a scalar. */
function str_field(array $body, string $key): string
{
    $value = $body[$key] ?? null;
    return (is_string($value) || is_numeric($value)) ? trim((string) $value) : '';
}

/** Raw (untrimmed) string value, used for passwords. */
function raw_str(array $body, string $key): string
{
    $value = $body[$key] ?? null;
    return (is_string($value) || is_numeric($value)) ? (string) $value : '';
}

/** Trimmed string value, or the default when missing or empty. */
function str_or(array $body, string $key, string $default): string
{
    $value = str_field($body, $key);
    return $value === '' ? $default : $value;
}
