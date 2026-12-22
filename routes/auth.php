<?php

declare(strict_types=1);

use Reply\Auth;
use Reply\Router;
use Reply\View;

/** @var Router $router */

$authRenderLogin = static function (string $email = '', string $next = '/', string $error = ''): void {
    View::render('auth/login', [
        'title' => 'Log in',
        'email' => $email,
        'next' => $next,
        'error' => $error,
    ], $error === '' ? 200 : 422);
};

$authRenderRegister = static function (string $username = '', string $email = '', array $errors = []): void {
    View::render('auth/register', [
        'title' => 'Register',
        'username' => $username,
        'email' => $email,
        'errors' => $errors,
    ], $errors === [] ? 200 : 422);
};

$router->get('/login', static function () use ($authRenderLogin): void {
    Auth::requireGuest();
    $rawNext = $_GET['next'] ?? null;
    $authRenderLogin('', safe_next(is_string($rawNext) ? $rawNext : null));
});

$router->post('/login', static function () use ($authRenderLogin): void {
    Auth::requireGuest();

    $email = input('email');
    $password = input('password');
    $next = safe_next(input('next'));

    if (!Auth::attempt($email, $password)) {
        // Generic message: do not reveal whether the email or password was wrong.
        $authRenderLogin(trim($email), $next, 'Invalid email or password.');
        return;
    }

    $user = Auth::user();
    if ($user !== null) {
        flash('success', 'Welcome back, @' . $user['username'] . '!');
    }
    redirect($next);
});

$router->get('/register', static function () use ($authRenderRegister): void {
    Auth::requireGuest();
    $authRenderRegister();
});

$router->post('/register', static function () use ($authRenderRegister): void {
    Auth::requireGuest();

    $username = input('username');
    $email = input('email');
    $password = input('password');

    if (Auth::register($username, $email, $password) === null) {
        $authRenderRegister(trim($username), trim($email), Auth::errors());
        return;
    }

    if (Auth::attempt($email, $password)) {
        $user = Auth::user();
        flash('success', $user !== null
            ? 'Welcome to REPLy, @' . $user['username'] . '!'
            : 'Your account is ready.');
        redirect('/');
    }

    flash('success', 'Your account is ready. Please log in.');
    redirect('/login');
});

$router->post('/logout', static function (): void {
    Auth::logout();
    redirect('/');
});
