<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Register</h1>
                <form method="post" action="/register">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input class="form-control" id="username" name="username" type="text" required
                               minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" id="email" name="email" type="email" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input class="form-control" id="password" name="password" type="password" required minlength="8">
                    </div>
                    <button class="btn btn-dark w-100" type="submit">Create account</button>
                </form>
                <p class="text-secondary small mt-3 mb-0">Already registered? <a href="/login">Log in</a></p>
            </div>
        </div>
    </div>
</div>
