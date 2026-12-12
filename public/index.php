<?php

declare(strict_types=1);

// Dev server convenience: let PHP's built-in server serve real files itself.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
    if (is_file($file)) {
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
