<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$env = static function (string $key, string $default = ''): string {
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

    if ($value === false || $value === null || $value === '') {
        return $default;
    }

    return (string) $value;
};

return [
    'env' => $env('APP_ENV', 'production'),
    'debug' => filter_var($env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim($env('APP_URL'), '/'),
    'name' => $env('APP_NAME', 'Блог'),
    'timezone' => $env('APP_TIMEZONE', 'UTC'),
    'rootPath' => $root,
    'publicPath' => $root . '/public',
    'templatesPath' => $root . '/templates',
    'cachePath' => $root . '/var/cache',
    'logPath' => $root . '/var/log',
    'uploadsPath' => '/' . trim($env('UPLOADS_PATH', '/uploads/covers'), '/'),
    'uploadMaxSize' => max(1, (int) $env('UPLOAD_MAX_SIZE', '5242880')),
    'perPage' => max(1, (int) $env('PAGINATION_PER_PAGE', '10')),
    'sessionLifetime' => max(60, (int) $env('SESSION_LIFETIME', '7200')),
    'dbDriver' => $env('DB_DRIVER', 'mysql'),
    'dbHost' => $env('DB_HOST', '127.0.0.1'),
    'dbPort' => (int) $env('DB_PORT', '3306'),
    'dbName' => $env('DB_NAME'),
    'dbUser' => $env('DB_USER'),
    'dbPass' => $env('DB_PASS'),
];
