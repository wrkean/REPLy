<?php

declare(strict_types=1);

/**
 * Bootstrap: autoloading, .env loading, and the shared helper functions.
 * Member 1 owns this file.
 */

// PSR-4 autoload: Reply\ => src/
spl_autoload_register(static function (string $class): void {
    $prefix = 'Reply\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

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
