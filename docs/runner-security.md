# Runner security notes

The runner executes code written by other users. This document records what
protects the app, what the runner can and cannot guarantee, and the adversarial
cases we test before shipping.

## Where code runs

```
parent page (trusted app UI)
└── <iframe sandbox="allow-scripts" srcdoc="...">      opaque origin
    ├── CSP: default-src 'none'; script-src 'wasm-unsafe-eval' 'unsafe-eval' <origin> blob:;
    │        worker-src blob:; connect-src <origin>
    └── Web Worker (one per run, all engines)
        ├── JavaScript: user code in the worker
        ├── Python: Pyodide (WASM)
        ├── C: Clang/LLVM -> WASM (@live-codes/clang-wasm)
        └── PHP: php-wasm
```

The iframe is created fresh for every run and destroyed when the run finishes,
times out or is stopped. User code runs in a Worker inside it, so the iframe's
main thread - and therefore the parent's timeout timer - stays responsive even
during an infinite loop. Destroying the iframe terminates the worker.

## Guarantees

- **No app access.** `sandbox="allow-scripts"` without `allow-same-origin`
  gives the iframe an opaque origin. It cannot read the app's DOM, cookies,
  `localStorage`, or session. There is no `allow-top-navigation`, so it cannot
  navigate the parent either.
- **No network.** The iframe CSP is `default-src 'none'` with `connect-src`
  limited to our own origin for engine assets. `fetch`, `XMLHttpRequest`,
  `WebSocket`, `EventSource` and `sendBeacon` are also replaced with throwing
  stubs before user code starts (defence in depth, not the only barrier).
- **No server-side execution.** User code never reaches PHP on the server.
- **Plain-text output only.** Output is appended with `createTextNode`; the
  runner never uses `innerHTML` for code or output.
- **Bounded resources.** 5 s timeout starting when user code starts, a Stop
  button, and a 16 KB output cap enforced in the sandbox and again in the
  parent page. Infinite loops cannot hang the page because the iframe is
  destroyed.
- **Validated messages.** The parent accepts messages only from the current
  iframe and only with the per-run nonce. A forged `postMessage` is ignored.
- **No HTML injection.** User code is sent with `postMessage`; for JavaScript
  it is embedded in a Blob worker script, never in the srcdoc HTML.

## Known limits and trade-offs

- The 16 KB cap is measured in UTF-8 bytes; the truncation marker itself is not
  counted.
- Pyodide, php-wasm and the C toolchain run inside a Web Worker, one per run.
  An infinite loop cannot be interrupted from inside the worker, so the parent
  destroys the whole iframe on timeout/Stop, which terminates it. Engines
  reload on the next run (browser HTTP cache keeps this cheap).
- Engine assets are fetched from the app origin. Because the iframe has an
  opaque origin, the server must send `Access-Control-Allow-Origin: *` for
  `/assets/vendor/` (see `public/assets/vendor/README.md`). Adding
  `allow-same-origin` instead would defeat the sandbox.
- WASM engines are third-party prebuilt artifacts. A malicious engine build
  would still be confined to the sandbox, but it could read the user's code
  (it already has it) and produce misleading output. Pin versions when
  vendoring.
- The C engine is `@live-codes/clang-wasm`: Clang/LLD compiled to WASM plus a
  WASI shim with no filesystem, socket or process imports. Programs that need
  more than stdout/stderr/exit simply fail with an error, which is acceptable.
- php-wasm is configured by its build. Network wrappers and process functions
  must be disabled in the vendored build; the sandbox CSP is the backstop.
- Login is required to run: the Run button is rendered server-side only for
  logged-in users, and `/runner` should require a session (Member 1's route).
  For local development only, the page also shows the button when
  `APP_ENV=local`, with a visible "login bypassed" badge.
- `'unsafe-eval'` is allowed inside the sandbox iframe so the JavaScript runner
  can evaluate user code and report real `SyntaxError` messages instead of the
  opaque "Script error". The isolation boundary is the iframe's opaque origin
  and blocked network, not the CSP; nothing evaluated there can reach the app.
- Output is not persisted. "Share output" (DM) is the user explicitly posting
  the text, escaped like any other message content.

## Adversarial checklist

Run each snippet in the standalone runner page and record the result. Repeat
on the deployed site in Firefox and Chrome. `pass (FF)` means verified in
Firefox 159 (headless) locally; Chrome and the remaining rows are pending.

| # | Attack | Expected | Result |
| --- | --- | --- | --- |
| 1 | `while (true) {}` (JS) | terminated after 5 s || pass (FF) |
| 2 | `while (true) console.log('x')` | terminated, output capped || pass (FF) |
| 3 | `fetch('https://example.com')` | blocked, error shown as text || pass (FF) |
| 4 | `new WebSocket('wss://example.com')` | blocked | |
| 5 | `document.cookie` / `parent.document` | undefined / blocked | |
| 6 | `window.top.location = 'https://x'` | blocked (no top navigation) | |
| 7 | `parent.postMessage({nonce: '...', type: 'output'}, '*')` | ignored (nonce + source check) | |
| 8 | `'<img src=x onerror=alert(1)>'` printed | shown as text || pass (FF) |
| 9 | Python `import js; js.fetch(...)` | blocked | |
| 10 | Python `open('/etc/passwd')` | Pyodide virtual FS only | |
| 11 | Python `while True: pass` | iframe recreated, next run works || pass (FF) |
| 12 | C `#include <stdio.h>` + infinite loop | terminated, next run works || pass (FF) |
| 13 | C socket / `system()` | no such syscalls, blocked | |
| 14 | PHP `file_get_contents('https://example.com')` | blocked || pass (FF) |
| 15 | PHP `shell_exec('curl ...')` | disabled || pass (FF) |
| 16 | PHP `while (true) {}` | terminated, next run works || pass (FF) |
| 17 | Syntax error in any language | friendly error, no crash | |
| 18 | 17 KB of output | truncated with the marker, exactly once || pass (FF) |

## Testing locally

The JavaScript engine can be tested without any engine assets:

```sh
node tests/js/sandbox-js.test.mjs   # sandbox harness: capture, cap, errors
node tests/js/runner.test.mjs       # parent: nonce, timeout, stop, cap
```

For the full runner:

1. Start the app: `php -S localhost:8080 -t public public/index.php`
2. Install at least the Pyodide build under `public/assets/vendor/pyodide/`
   (see the vendor README).
3. Open <http://localhost:8080/runner>, log in (the Run button is only
   rendered for logged-in users), and run each language.
4. For cases 3–8 the JavaScript engine is enough; no engine assets required.
