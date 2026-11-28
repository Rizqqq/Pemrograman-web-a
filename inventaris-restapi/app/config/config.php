<?php

define('ROOT_PATH', dirname(__DIR__, 2));

// Muat file .env secara sederhana
$envFile = ROOT_PATH . '/.env';
if (is_file($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val);
        if ((str_starts_with($val, '"') && str_ends_with($val, '"'))
            || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        if (!array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $val;
        }
    }
}

$env = static fn(string $key, $default = null) => $_ENV[$key] ?? $default;

define('APP_NAME', (string) $env('APP_NAME', 'Inventory REST API'));
define('APP_ENV', (string) $env('APP_ENV', 'local'));
define('APP_DEBUG', filter_var($env('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOLEAN));
define('APP_TIMEZONE', (string) $env('APP_TIMEZONE', 'Asia/Jakarta'));

date_default_timezone_set(APP_TIMEZONE);

$baseUrl = rtrim((string) $env('BASE_URL', 'http://localhost:8001'), '/');
define('BASE_URL', $baseUrl);
define('BASEURL', $baseUrl);

define('API_VERSION', 'v1');

// Database
define('DB_HOST', (string) $env('DB_HOST', 'localhost'));
define('DB_PORT', (string) $env('DB_PORT', '3306'));
define('DB_NAME', (string) $env('DB_NAME', 'db_inventory'));
define('DB_USER', (string) $env('DB_USER', 'root'));
define('DB_PASS', (string) $env('DB_PASS', ''));

// API Settings
define('API_ALLOWED_ORIGINS', (string) $env('API_ALLOWED_ORIGINS', '*'));
define('API_RATE_LIMIT', (int) $env('API_RATE_LIMIT', 60));
define('API_RATE_WINDOW', (int) $env('API_RATE_WINDOW', 60));
define('API_RATE_LIMIT_DIR', ROOT_PATH . '/storage/rate-limits');
define('API_DEFAULT_LIMIT', (int) $env('API_DEFAULT_LIMIT', 10));
define('API_MAX_LIMIT', (int) $env('API_MAX_LIMIT', 100));
define('API_MAX_BODY_MB', (float) $env('API_MAX_BODY_MB', 1));
define('API_MAX_BODY_BYTES', (int) (API_MAX_BODY_MB * 1024 * 1024));
define('API_IDEMPOTENCY_TTL', (int) $env('API_IDEMPOTENCY_TTL', 86400));
define('API_LOG_REQUESTS', filter_var($env('API_LOG_REQUESTS', 'true'), FILTER_VALIDATE_BOOLEAN));