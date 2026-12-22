<?php
/**
 * @var string $username Entered username, preserved after a failed submission
 * @var string $email    Entered email, preserved after a failed submission
 * @var array<string, string> $errors Field-specific validation errors
 */
$usernameError = $errors['username'] ?? '';
$emailError = $errors['email'] ?? '';
$passwordError = $errors['password'] ?? '';
$formError = $errors['form'] ?? '';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Register</h1>
                <?php if ($formError !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($formError) ?></div>
                <?php endif; ?>
                <form method="post" action="/register">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input class="form-control<?= $usernameError !== '' ? ' is-invalid' : '' ?>"
                               id="username" name="username" type="text" value="<?= e($username) ?>"
                               required minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+"
                               autocomplete="username" autofocus>
                        <?php if ($usernameError !== ''): ?>
                            <div class="invalid-feedback d-block"><?= e($usernameError) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control<?= $emailError !== '' ? ' is-invalid' : '' ?>"
                               id="email" name="email" type="email" value="<?= e($email) ?>"
                               maxlength="254" autocomplete="email" required>
                        <?php if ($emailError !== ''): ?>
                            <div class="invalid-feedback d-block"><?= e($emailError) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control<?= $passwordError !== '' ? ' is-invalid' : '' ?>"
                               id="password" name="password" type="password"
                               required minlength="8" maxlength="72" autocomplete="new-password">
                        <?php if ($passwordError !== ''): ?>
                            <div class="invalid-feedback d-block"><?= e($passwordError) ?></div>
                        <?php else: ?>
                            <div class="form-text">At least 8 characters.</div>
                        <?php endif; ?>
                    </div>
                    <button class="btn btn-dark w-100" type="submit">Create account</button>
                </form>
                <p class="text-secondary small mt-3 mb-0">Already registered? <a href="/login">Log in</a></p>
            </div>
        </div>
    </div>
</div>
