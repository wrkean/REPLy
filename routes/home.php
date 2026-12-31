<?php

declare(strict_types=1);

use Reply\Router;
use Reply\View;

/** @var Router $router */

// The feed owns '/'. Ako owns '/runner'.
$router->get('/runner', static fn() => View::render('runner', ['title' => 'Runner']));
