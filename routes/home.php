<?php

declare(strict_types=1);

use Reply\Router;
use Reply\View;

/** @var Router $router */

// Kent replaces '/' with the real feed when it lands. Ako owns '/runner'.
$router->get('/', static fn() => View::render('home', ['title' => 'Home']));
$router->get('/runner', static fn() => View::render('runner', ['title' => 'Runner']));
