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

use Reply\Router;

$router = new Router();

// Each member registers routes in their own file: routes/auth.php, routes/feed.php, ...
foreach (glob(dirname(__DIR__) . '/routes/*.php') ?: [] as $routeFile) {
    require $routeFile;
}

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
