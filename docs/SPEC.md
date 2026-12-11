# REPLy – Spec

Short spec for the project. Source brief: `Handoff REPLy.md`.

## Scope

Social app for developers with runnable code in posts and DMs.

**Core features:** accounts/login, profiles, feed, runnable code posts, comments, reactions, follow/unfollow, project-sharing posts, DMs with runnable snippets and a Share output action.

**Out of scope:** live co-editing, server-side code execution, email verification, run quotas, notifications, advanced search, groups, recommendations, file uploads/hosting, moderation tooling, authoring WebAssembly/Rust engine code (prebuilt WASM engines are used).

## Confirmed decisions

| Topic | Decision |
| --- | --- |
| Hosting | Render free web service (Docker, public HTTPS) |
| Backend | Plain PHP + PDO, no framework |
| Frontend | PHP-rendered views + Bootstrap 5 |
| Database | Supabase Postgres, direct connection via `pdo_pgsql` |
| Runnable languages | JavaScript (Web Worker), Python (Pyodide), C (Clang→WASM), PHP (php-wasm) |
| Runner limits | 5 s timeout, 16 KB output cap |
| Reactions | 👍 🔥 🐛 💡 |
| Delete | Delete own post only |
| Realtime DMs | Supabase Realtime if cheap, otherwise polling |

## Data model (draft)

- `users` – id, username, email, password_hash, bio, avatar_url, created_at
- `posts` – id, user_id, kind (`code`/`project`), body, code, language (`javascript`/`python`/`c`/`php`), title, description, tags[], link, created_at
- `comments` – id, post_id, user_id, body, created_at
- `reactions` – post_id, user_id, emoji; unique per (post, user)
- `follows` – follower_id, followee_id
- `conversations` / `conversation_participants`
- `messages` – id, conversation_id, sender_id, body, snippet_code, snippet_language (`javascript`/`python`/`c`/`php`), shared_output, created_at

## Run-code flow

1. User clicks **Run** (never automatic).
2. Code is sent to a sandboxed iframe (`sandbox="allow-scripts"`, restrictive CSP, no network).
3. The language engine runs inside the sandbox (see the table below).
4. Output is captured, truncated at 16 KB with a marker, rendered as plain text only.
5. A 5 s timeout or the **Stop** button terminates the run; the engine reloads on the next run.

Login is required to run code.

## Runnable languages

| Language | Engine | Notes |
| --- | --- | --- |
| JavaScript | Web Worker | Native browser engine. |
| Python | Pyodide | CPython compiled to WASM. |
| C | Clang/LLVM → WASM | Compile, then run the produced module, inside the sandbox. |
| PHP | php-wasm | PHP compiled to WASM. |

All engines are prebuilt WASM artifacts served by the app; the team writes no
engine code. Every language gets the same guarantees: run on click, no network,
5 s timeout, Stop, 16 KB output cap, plain-text output.

## DM flow

- Messages may carry a snippet (code + language).
- Either participant can hit Run; the snippet runs in the runner's own browser.
- **Share output** posts the result into the conversation for both people to see.

## Security hygiene

- Escape all user content on output (code and output especially).
- CSRF tokens on state-changing requests.
- `password_hash()` / `password_verify()` for passwords.
- Secrets only in `.env` (git-ignored).

## Build order

1. Auth
2. Posts + feed
3. Safe in-browser runner
4. DMs with runnable snippets
5. Social extras

## Open questions

- Timeout/output specifics are set (5 s / 16 KB); revisit if demos need more.
- Whether the professor has published grading criteria.
