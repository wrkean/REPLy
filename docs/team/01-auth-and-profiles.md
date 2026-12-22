# Member 1 – Foundation, Auth & Profiles

You unblock everyone else. Ship the skeleton and the shared helpers first,
before building profile features.

## Mission

A stranger can register, log in, log out, see their profile, and edit it.
Every other module can rely on your session, CSRF, escaping, and view helpers.

## You own

```
public/index.php          front controller: dev asset server + dispatch
public/.htaccess          rewrite to front controller
routes/auth.php           login/register/logout routes (one file per module)
src/Auth.php              sessions, register/login/logout, current user
src/Csrf.php              token generation + verification
src/Session.php           session start, idle timeout, flash messages
src/Router.php            route registration, dispatch, default CSRF check
src/View.php              render templates inside views/layout.php
src/bootstrap.php         autoload, .env loader, e(), error handling
src/helpers.php           csrf_token(), flash(), redirect(), abort(), ...
views/layout.php          Bootstrap layout + nav (login state)
views/auth/*              register, login
views/profile/*           profile, edit
src/Profile.php           profile queries
```

Do **not** touch `src/Database.php` (shared), the runner (`assets/js/runner.js`),
or DM code.

Runner route/login guard and the asset headers in `public/index.php` are covered in [03-runner-and-sandbox.md](03-runner-and-sandbox.md).

## App skeleton

- [x] Front controller with a small pattern router (GET/POST, `{param}`),
      404 and 405 pages.
- [x] `views/layout.php` with Bootstrap 5 CDN, nav showing Login/Register or
      username/Logout.
- [x] `src/bootstrap.php`: PSR-4 autoloader for `Reply\`, `.env` loader,
      `e()` helper, and `Session::start()` with `HttpOnly`, `SameSite=Lax`,
      `Secure` when HTTPS.
- [x] Flash messages (success/error) rendered in the layout.
- [x] `Reply\View::render()` so every page uses one layout.

## Authentication

- [x] `Auth::register()`: validate username (3–30 chars, `[A-Za-z0-9_]`), email,
      password (min 8); unique checks; `password_hash()`; insert into `users`.
- [x] `Auth::login()`: `password_verify()`, `session_regenerate_id(true)`,
      store user id. Generic error message (don't reveal which field was wrong).
- [x] `/logout` POST with CSRF.
- [x] CSRF helper: one token per session, `hash_equals()`, hidden input in every form.
- [x] Redirect rules: guests to `/login?next=...`, logged-in users away from
      `/login` and `/register`.

## Profiles

- [ ] `/profile/{username}`: bio, join date, post count, follower/following
      counts, that user's posts.
- [ ] `/settings`: edit bio (max 300 chars), username, email; optional avatar
      URL. Require current password to change email/password.
- [ ] Following/followers lists on the profile (queries against `follows`).
- [ ] Empty states and 404 for unknown usernames.
- [ ] Delete account? **Only if** the team agrees; otherwise skip.

## Hardening

- [ ] Review every form for CSRF, every output for `e()`.
- [ ] Session fixation / expired session behavior.
- [ ] Help others integrate with your helpers; write a short usage note in
      `docs/team/README.md` if anything changed.

## Definition of done

- [ ] Register → login → edit profile → logout works twice in a row with two
      different accounts.
- [ ] Bad password, duplicate username, and duplicate email show friendly errors.
- [ ] Every POST form has a CSRF token and fails cleanly without it.
- [ ] No page prints unescaped user content.

## Testing checklist

1. Register with a 2-char username → rejected.
2. Register with an existing email → friendly error.
3. Login with wrong password → generic error, still logged out.
4. Visit `/profile/you` as guest → redirects to login; after login → returns.
5. Edit bio to `<script>alert(1)</script>` → displayed as text everywhere.
6. Logout via GET URL → does nothing (POST only).
