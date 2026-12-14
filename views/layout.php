<?php

/**
 * @var string $content Already-rendered page HTML (each view escapes its own data)
 * @var string $title   Page title
 */

use Reply\Auth;
use Reply\Session;

$user = Auth::user();
$alertClass = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'];
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <title><?= e($title) ?> · REPLy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>

<body class="bg-body-tertiary" data-logged-in="<?= $user !== null ? '1' : '0' ?>">
    <nav class="navbar navbar-expand-lg bg-dark border-bottom border-body" data-bs-theme="dark">
        <div class="container">
            <a class="navbar-brand fw-bold" href="/">REPLy</a>
            <div class="navbar-nav me-auto">
                <a class="nav-link" href="/">Feed</a>
                <a class="nav-link" href="/runner">Runner</a>
            </div>
            <div class="navbar-nav align-items-lg-center gap-lg-2">
                <?php if ($user !== null): ?>
                    <a class="nav-link" href="/profile/<?= e(rawurlencode((string) $user['username'])) ?>">@<?= e((string) $user['username']) ?></a>
                    <a class="nav-link" href="/settings">Settings</a>
                    <form method="post" action="/logout" class="d-flex">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-light btn-sm" type="submit">Log out</button>
                    </form>
                <?php else: ?>
                    <a class="nav-link" href="/login">Log in</a>
                    <a class="nav-link" href="/register">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <main class="container py-4">
        <?php foreach (Session::pullFlash() as $flash): ?>
            <div class="alert alert-<?= e($alertClass[$flash['type']] ?? 'info') ?>" role="alert"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>

</html>