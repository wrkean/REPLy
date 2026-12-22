<?php

declare(strict_types=1);

use Reply\Csrf;
use Reply\Session;
use Reply\View;

function csrf_token(): string
{
    return Csrf::token();
}

function flash(string $type, string $message): void
{
    Session::flash($type, $message);
}

/** Read one form field as a plain string. Arrays and missing fields become ''. */
function input(string $key, ?array $source = null): string
{
    $value = ($source ?? $_POST)[$key] ?? '';

    return is_string($value) ? $value : '';
}

/** Only same-site paths such as /profile/mina. Blocks open redirects (//evil.com, https://...). */
function is_safe_path(?string $path): bool
{
    return $path !== null
        && $path !== ''
        && $path[0] === '/'
        && !str_starts_with($path, '//')
        && !str_contains($path, chr(92))         // chr(92) is a backslash
        && !preg_match('/[[:cntrl:]]/', $path);  // no line breaks or control characters
}

/**
 * Only same-site paths are accepted as a post-login destination. Auth pages
 * are rejected too, so login cannot redirect back to itself.
 */
function safe_next(?string $next, string $fallback = '/'): string
{
    if (!is_safe_path($next)) {
        return $fallback;
    }

    $path = parse_url($next, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return $fallback;
    }

    $normalized = $path === '/' ? '/' : strtolower(rtrim($path, '/'));
    foreach (['/login', '/register', '/logout'] as $blocked) {
        if ($normalized === $blocked || str_starts_with($normalized, $blocked . '/')) {
            return $fallback;
        }
    }

    return $next;
}

function redirect(string $path, int $status = 303): never
{
    if (!is_safe_path($path)) {
        $path = '/';
    }
    header('Location: ' . $path, true, $status);
    exit;
}

/** Render the error page and stop. */
function abort(int $status, string $message = ''): never
{
    $defaults = [
        403 => 'You are not allowed to do that.',
        404 => 'That page does not exist.',
        405 => 'That action is not allowed here.',
        419 => 'Your session expired. Go back, refresh the page and try again.',
        500 => 'Something went wrong on our side.',
    ];

    View::render('errors/error', [
        'title' => 'Error ' . $status,
        'status' => $status,
        'message' => $message !== '' ? $message : ($defaults[$status] ?? 'Something went wrong.'),
    ], $status);
    exit;
}

function send_security_headers(): void
{
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN'); // not DENY: the runner iframe lives on our own site
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (Session::isHttps()) {
        header('Strict-Transport-Security: max-age=15552000');
    }
}
