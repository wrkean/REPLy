<?php
/**
 * @var string $email Entered email, preserved after a failed attempt
 * @var string $next  Safe post-login path
 * @var string $error Generic login error, empty when there is none
 */
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Log in</h1>
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                <?php endif; ?>
                <form method="post" action="/login">
                    <?= csrf_field() ?>
                    <input type="hidden" name="next" value="<?= e($next) ?>">
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" id="email" name="email" type="email"
                               value="<?= e($email) ?>" autocomplete="email" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control" id="password" name="password" type="password"
                               autocomplete="current-password" required>
                    </div>
                    <button class="btn btn-dark w-100" type="submit">Log in</button>
                </form>
                <p class="text-secondary small mt-3 mb-0">No account? <a href="/register">Register</a></p>
            </div>
        </div>
    </div>
</div>
