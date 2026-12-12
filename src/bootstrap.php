<?php

declare(strict_types=1);

/**
 * Bootstrap: autoloading, .env loading, and the shared helper functions.
 * Member 1 owns this file.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

// Minimal .env loader (KEY=VALUE, # comments, optional quotes).
$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[0] === substr($value, -1)) {
            $value = substr($value, 1, -1);
        }
        $_ENV[$key] ??= $value;
        $_SERVER[$key] ??= $value;
    }
}

function env(string $key, ?string $default = null): ?string
{
    if (isset($_ENV[$key])) {
        return $_ENV[$key];
    }
    if (isset($_SERVER[$key])) {
        return $_SERVER[$key];
    }
    $value = getenv($key);

    return $value === false ? $default : $value;
}

/** Escape user content for HTML output. Use for every value printed in a view. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Hidden CSRF input for forms. */
function csrf_field(): string
{
    return Reply\Csrf::field();
}

/** Abort the request unless the POST carries a valid CSRF token. */
function verify_csrf(): void
{
    Reply\Csrf::verify();
}

date_default_timezone_set('UTC');

require __DIR__ . '/helpers.php';

$debug = env('APP_ENV') === 'local';
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0'); // never show errors to strangers
ini_set('log_errors', '1');
mb_internal_encoding('UTF-8');

set_exception_handler(static function (Throwable $e) use ($debug): void {
    error_log((string) $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo $debug
        ? '<pre>' . e((string) $e) . '</pre>'
        : '<h1>Something went wrong.</h1><p>Please try again.</p>';
});

// Command-line tools (PHPUnit) need neither headers nor a session.
if (PHP_SAPI !== 'cli') {
    send_security_headers();
    Reply\Session::start();
}
