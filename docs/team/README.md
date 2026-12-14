# REPLy Team Plan

Four people, one goal: the demo loop working flawlessly on a public deployment
with several accounts.

> Names are placeholders (`Member 1`–`Member 4`). Each person's guide is in
> this folder.

## Ownership

| Member | Role | Owns |
| --- | --- | --- |
| Member 1 | Foundation, Auth & Profiles | App skeleton, sessions, CSRF, register/login, profiles, settings |
| Member 2 | Feed & Social | Posts, feed, comments, reactions, follows, tags, delete own post |
| Member 3 | Runner & Sandbox | In-browser execution (JS, Python, C, PHP), timeout/stop, output capture, shared runner module |
| Member 4 | Messaging & Deployment | DMs with runnable snippets, Share output, Render deployment, demo prep |

## Shared rules

- **Branches:** short-lived branches per task (e.g. `feat/auth-skeleton`,
  `feat/runner`), merged into `main` by pull request and deleted afterwards.
- **Never edit another member's module without asking.** Shared helpers are
  owned by Member 1; request changes there through them.
- **Escape everything you print.** Use the shared `e()` helper for all user
  content, especially code and run output.
- **All SQL through prepared statements** (`$pdo->prepare(...)->execute([...])`).
- **CSRF on every POST** except the runner (client-side only).
- **Commit small and often.** Never commit `.env` or secrets.
- **Keep `main` deployable.** Member 4 keeps the live deployment current.

## Shared interfaces

```php
// Member 1 provides
Reply\Auth::user(): ?array          // current user row or null
Reply\Auth::requireLogin(): void    // redirect to /login if guest
Reply\Auth::id(): ?string
csrf_field(): string                // hidden input for forms
verify_csrf(): void                 // aborts with 419 on bad token
e(?string $s): string               // HTML escaping
Reply\View::render(string $tpl, array $data = []): void
```

```js
// Member 3 provides (assets/js/runner.js)
Runner.run({
  language: 'javascript' | 'python' | 'c' | 'php',
  code: string,
  output: HTMLElement,     // plain-text output is appended - clear it first
  onState: (state) => {}   // 'loading' | 'running' | 'done' | 'timedout' | 'stopped'
}): Promise<{ output: string, timedOut: boolean, stopped: boolean }>
Runner.stop()              // stop the current run
Runner.isRunning(): boolean
```

Only one run is active at a time. `result.output` is the final capped string
to use for **Share output**. Integration example and rules:
`docs/team/03-runner-and-sandbox.md`.

## Integration order

Work in this order so each step can be integrated as soon as it lands:

1. Skeleton + auth (Member 1)
2. Posts + feed (Member 2)
3. Runner (Member 3) – standalone first, then wired into feed and DMs
4. DMs + deployment (Member 4) – deployment from the start, DMs after the feed
5. Social extras (reactions, follows, tags) and hardening

## Demo script (everyone rehearses this)

1. Log in as User A, post a JavaScript snippet to the feed.
2. Log in as User B, press **Run** and show the output.
3. B follows A, reacts 🔥, comments.
4. B opens a DM with A, sends a runnable snippet.
5. A presses **Run**, then **Share output**; both see the result.
6. Show Python, C and PHP snippets, a timeout + **Stop**, and 404/empty states.
