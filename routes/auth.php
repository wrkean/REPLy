<?php

declare(strict_types=1);

use Reply\Auth;
use Reply\Router;
use Reply\View;

/** @var Router $router */

// TEMPORARY: same behavior as the old route array.
$router->get('/login', static fn() => View::render('auth/login', ['title' => 'Log in']));
$router->get('/register', static fn() => View::render('auth/register', ['title' => 'Register']));
$router->post('/logout', static function (): void {
    Auth::logout();
    redirect('/');
});
