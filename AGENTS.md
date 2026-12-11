# AGENTS.md – REPLy

Guidance for AI agents working in this repo. Read `docs/SPEC.md` and
`Handoff REPLy.md` before changing anything.

## What this project is

A publicly deployed social app for developers where code snippets run in the
feed and in DMs. Graded course project: PHP + Supabase Postgres, built by a
team of four in about a month, judged in a live demo. Optimize for the demo
loop working reliably with several accounts.

## Stack and layout

- Plain PHP 8.3+ with PDO, no framework. Bootstrap 5 frontend.
- Supabase Postgres is the only database. Connect through
  `Reply\Database::connection()` in `src/Database.php` (reads `DATABASE_URL`).
- Hosting target: Render free web service (Docker).
- In-browser runner: sandboxed iframe with prebuilt WASM engines - Web Worker
  for JavaScript, Pyodide for Python, Clang→WASM for C, php-wasm for PHP.
  Limits: 5 s timeout, 16 KB output.

```
src/         PHP classes (namespace Reply\)
docs/        Specs and decisions
.env.example Template for local env; copy to .env
```

## Rules

- **Never commit secrets.** Real connection strings and passwords live in
  `.env` only.
- **Escape all user content on output**, especially code and run output. Run
  output is always rendered as plain text, never HTML.
- **CSRF protection** on every state-changing request.
- Passwords use `password_hash()` / `password_verify()`.
- Code runs only in the visitor's browser, on click, in an isolated sandbox
  with no network access. Never add server-side execution.
- Snippets run in **JavaScript**, **Python**, **C**, and **PHP**. The app itself
  is written in PHP, and PHP snippets also run in the browser sandbox.
- Ask before expanding scope. In scope: auth, profiles, feed, runnable code
  posts, comments, reactions (👍 🔥 🐛 💡), follows, project posts, DMs with
  runnable snippets and Share output, delete own post.
- Out of scope: live co-editing, server-side execution, email verification,
  quotas, notifications, advanced search, groups, recommendations, uploads,
  authoring WebAssembly/Rust engine code (prebuilt WASM engines are used).

## Conventions

- Small, focused changes; keep modules separated (auth, posts, runner,
  messaging) because four people work in parallel.
- Build in thin vertical slices: auth → posts/feed → runner → DMs → extras.
- Plain PHP templates; escape with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Keep deployment working early; don't leave it to the final days.
- Run `php -l` on changed PHP files before committing.
- Commit after each small logical change. Never push without being asked.
