# Member 3 – Runner & Sandbox

This is the security-critical module. Strangers' code will run in other
people's browsers, so build it standalone first, test it adversarially, and
only then wire it into the feed and DMs.

**Status:** the runner module itself is implemented and merged into `main`
(`feat/runner`, PR #1). Integration into the feed and DMs is still open
(Members 2 and 4). Local engine builds are installed but not committed - see
[Engine assets](#engine-assets).

## Mission

One shared in-browser runner for **JavaScript**, **Python**, **C**, and **PHP**:
run on click, inside an isolated sandbox, with no network, a 5 s timeout, a Stop
button, and output capped at 16 KB and rendered as plain text.

## You own

```
public/assets/js/runner.js       the shared module (contract: Runner.run)
public/assets/js/sandbox.js      the harness that runs inside the sandbox iframe
public/assets/vendor/           prebuilt engines + CodeMirror (see README there)
views/runner.php                standalone test page
docs/runner-security.md         threat notes + test cases
docs/team/03-runner-and-sandbox.md
```

Do not touch feed/DM views; expose `Runner.run()` and let Members 2 and 4 call it.

## Architecture

```
parent page (trusted app UI)
└── <iframe sandbox="allow-scripts" srcdoc="...">      opaque origin
    ├── CSP: default-src 'none'; script-src 'wasm-unsafe-eval' 'unsafe-eval' <origin> blob:;
    │        worker-src blob:; connect-src <origin>
    └── Web Worker (one per run, all engines)
        ├── JavaScript: user code evaluated in the worker
        ├── Python: Pyodide (WASM)
        ├── C: Clang/LLVM -> WASM (@live-codes/clang-wasm)
        └── PHP: php-wasm
```

Key rules:

- `sandbox="allow-scripts"` **only** – never `allow-same-origin`, never
  `allow-top-navigation`. The iframe gets an opaque origin, so it cannot read
  the app's cookies, session, or DOM.
- Every language runs in a **Web Worker inside the iframe**. That keeps the
  iframe's main thread responsive, so the parent's 5 s timer can always destroy
  the iframe on timeout or Stop.
- Engines are self-hosted under `public/assets/vendor/` (the sandbox CSP forbids
  CDNs). No engine code is written by the team.
- User code is passed with `postMessage` (or a Blob worker script), never
  concatenated into HTML.
- Messages from the iframe are validated by source **and** a per-run nonce.
- Output is capped at 16 KB in the sandbox and again in the parent, and only
  ever appended as text nodes.

## Checklist

### JavaScript runner

- [x] Standalone page: editor, language select, Run, Stop, output panel.
- [x] Sandboxed iframe + Blob worker + message protocol.
- [x] Console/error capture, output cap, 5 s timeout, Stop.
- [x] `Runner.run()` API as agreed in `docs/team/README.md`.
- [x] Real syntax-error messages (the sandbox allows `'unsafe-eval'` for this).

### Python runner

- [x] Vendor Pyodide locally (`public/assets/vendor/pyodide/`), loader, loading state.
- [x] Python output capture (`stdout`/`stderr` redirect through Pyodide).
- [x] Timeout/stop by destroying the iframe (verified: infinite loop, next run works).

### C runner

- [x] Vendor the Clang/LLVM WASM toolchain (`@live-codes/clang-wasm`).
- [x] Compile user C inside the sandbox; compiler errors shown as plain text.
- [x] Run the module and capture its output.
- [x] Timeout covers compile **and** run; Stop kills both.

### PHP runner

- [x] Vendor php-wasm locally.
- [x] Capture PHP output (`echo`, warnings) and errors as plain text.
- [x] Disable network wrappers and process execution functions before running.
- [x] Timeout/stop by destroying the iframe (verified: infinite loop, next run works).

### Integration and hardening

- [ ] Wire Run into feed post cards (Member 2 provides the UI hook).
- [ ] Wire Run into DM snippet messages (Member 4).
- [x] Adversarial pass in Firefox 159; fix findings (Chrome still pending).
- [x] Output/share flow: `Runner.run()` resolves the final output string.
- [x] Snippet size cap (20 KB) enforced in the UI.
- [ ] Re-run the full checklist on the deployed site, in Firefox and Chrome.
- [x] Document limits and known trade-offs in `docs/runner-security.md`.

## Integration for Members 2 and 4

`public/assets/js/runner.js` is the only file you need. It must be loaded on
the page (it has no dependencies).

```js
const outputEl = card.querySelector('.run-output'); // a real element
const runBtn = card.querySelector('.run-btn');
const stopBtn = card.querySelector('.stop-btn');

runBtn.addEventListener('click', async () => {
    if (Runner.isRunning()) return;

    outputEl.textContent = ''; // clear before every run

    try {
        const result = await Runner.run({
            language: post.language, // 'javascript' | 'python' | 'c' | 'php'
            code: post.code,
            output: outputEl,        // plain text is appended here
            onState: (state) => {
                // 'loading' | 'running' | 'done' | 'timedout' | 'stopped'
                const busy = state === 'loading' || state === 'running';
                runBtn.disabled = busy;
                stopBtn.disabled = !busy;
            },
        });

        // result = { output, timedOut, stopped }
        // result.output is the final plain-text string - keep it for Share output.
    } catch (error) {
        outputEl.textContent = String(error.message || error);
    }
});

stopBtn.addEventListener('click', () => Runner.stop());
```

Rules for integrations:

- **Clear** the output element before each run; the runner appends.
- Only one run at a time (global). `Runner.run()` rejects if one is active;
  check `Runner.isRunning()` to disable other Run buttons.
- `onState('loading')` means the WASM engine is still loading - show a loading
  state. The 5 s timeout only starts at `'running'`.
- Render `result.output` with `textContent`/`e()`, never `innerHTML`, when
  showing or sharing it.
- Enforce the 20 KB snippet cap before calling `Runner.run()`.
- Don't put the Run button inside the output element.

## Engine assets

The WASM engines are large and **not committed**:

- `public/assets/vendor/pyodide/` – Pyodide
- `public/assets/vendor/c/` – `@live-codes/clang-wasm`
- `public/assets/vendor/php-wasm/` – `php-wasm` 8.4

`public/assets/vendor/README.md` documents each layout. The deployment image
must download them at build time (Member 4). They must be served with
`Access-Control-Allow-Origin: *` because the sandbox iframe has an opaque
origin; `public/index.php` does this for `php -S`, and `.htaccess` covers
Apache. CodeMirror (editor) is small and **is** committed.

## Testing

```sh
node tests/js/sandbox-js.test.mjs   # sandbox harness: capture, cap, errors
node tests/js/runner.test.mjs       # parent: nonce, timeout, stop, cap
php -l views/runner.php
```

Then open `/runner` and run each language, including an infinite loop and Stop.
In local development (`APP_ENV=local`) the Run button is shown without login;
in every other environment it requires a session.

## Definition of done

- [ ] JavaScript, Python, C and PHP all run and show output in the feed and in DMs.
- [x] Infinite loops stop at ~5 s; Stop works; the next run still works.
- [x] Output over 16 KB is truncated with the marker.
- [x] No test can reach the network (verified JS and PHP); the opaque origin
  blocks the app DOM, cookies and localStorage.
- [x] Output is always plain text.

## Adversarial checklist

Run each snippet and record the result. `pass (FF)` = verified in Firefox 159
(headless) locally; Chrome and the remaining rows are pending.

| Attack | Expected | Result |
| --- | --- | --- |
| `while (true) {}` (JS) | terminated after 5 s, Stop also works | pass (FF) |
| `while (true) console.log('x')` | terminated, output capped | pass (FF) |
| `fetch('https://example.com')` | blocked (CSP), error shown as text | pass (FF) |
| `new WebSocket('wss://example.com')` | blocked | |
| `document.cookie` / `parent.document` | undefined / blocked | |
| `window.top.location = 'https://x'` | blocked (no top navigation) | |
| `postMessage({fake: true}, '*')` on parent | ignored (nonce check) | covered by unit test |
| `'<img src=x onerror=alert(1)>'` printed | shown as text | pass (FF) |
| Python `import js; js.fetch(...)` | blocked | |
| Python `open('/etc/passwd')` | Pyodide virtual FS only | |
| Python infinite loop | iframe recreated, next run works | pass (FF) |
| C `#include <stdio.h>` + infinite loop | terminated, next run works | pass (FF) |
| C opening a socket / shelling out | no syscalls, blocked | |
| PHP `file_get_contents('https://example.com')` | blocked | pass (FF) |
| PHP `shell_exec('curl ...')` | disabled | pass (FF) |
| PHP `while (true) {}` | terminated, next run works | pass (FF) |
| Syntax error in any language | friendly error, no crash | JS pass; engines show their own errors |

## Coordination notes

- `Runner.run()` is published; Members 2 and 4 can integrate now.
- Agreed snippet size cap: 20 KB.
- Engine bundles are large: one fresh engine load per run (no session cache,
  by decision). The browser HTTP cache avoids re-downloading.
