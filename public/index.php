<?php

declare(strict_types=1);

// Dev server convenience: let PHP's built-in server serve real files itself.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
    if (is_file($file)) {
        // The runner sandbox has an opaque origin, so its wasm/module fetches
        // are cross-origin. Apache gets this from .htaccess; php -S needs it
        // here. The file is streamed by us because php -S drops headers set
        // by a router that returns false.
        if (str_starts_with($file, __DIR__ . '/assets/vendor/')) {
            $types = [
                'js' => 'application/javascript',
                'mjs' => 'application/javascript',
                'wasm' => 'application/wasm',
                'json' => 'application/json',
                'zip' => 'application/zip',
                'css' => 'text/css; charset=utf-8',
                'html' => 'text/html; charset=utf-8',
                'ts' => 'text/plain; charset=utf-8',
            ];
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

            header('Access-Control-Allow-Origin: *');
            header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
            header('Content-Length: ' . filesize($file));
            readfile($file);

            return;
        }

        return false;
    }
}

require dirname(__DIR__) . '/src/bootstrap.php';

use Reply\Auth;
use Reply\View;

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    // Secure only when the request really is HTTPS (directly or via a proxy).
    'cookie_secure' => (($_SERVER['HTTPS'] ?? '') === 'on')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
]);

/** Route table: method => path => handler. Member 1 owns this file. */
$routes = [
    'GET' => [
        '/' => static fn () => View::render('home'),
        '/login' => static fn () => View::render('auth/login'),
        '/register' => static fn () => View::render('auth/register'),
        '/runner' => static fn () => View::render('runner'),
    ],
    'POST' => [
        '/login' => static function (): void {
            verify_csrf();
            // TODO: Auth::attempt() + redirect.
            header('Location: /login');
            exit;
        },
        '/register' => static function (): void {
            verify_csrf();
            // TODO: Auth::register() + redirect.
            header('Location: /register');
            exit;
        },
        '/logout' => static function (): void {
            verify_csrf();
            Auth::logout();
            header('Location: /');
            exit;
        },
    ],
];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';

$handler = $routes[$method][$path] ?? null;

if ($handler === null) {
    http_response_code(404);
    View::render('errors/404');

    return;
}

$handler();
