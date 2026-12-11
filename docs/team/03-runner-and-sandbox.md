# Member 3 – Runner & Sandbox

This is the security-critical module. Strangers' code will run in other
people's browsers, so build it standalone first, test it adversarially, and
only then wire it into the feed and DMs.

## Mission

One shared in-browser runner for **JavaScript**, **Python**, **C**, and **PHP**:
run on click, inside an isolated sandbox, with no network, a 5 s timeout, a Stop
button, and output capped at 16 KB and rendered as plain text.

## You own

```
public/assets/js/runner.js      the shared module (contract: Runner.run)
public/runner.php or view      standalone test page (before integration)
public/assets/vendor/pyodide/  self-hosted Pyodide build
public/assets/vendor/c/        self-hosted Clang/LLVM WASM toolchain
public/assets/vendor/php-wasm/ self-hosted php-wasm build
docs/runner-security.md        threat notes + test cases
```

Do not touch feed/DM views; expose `Runner.run()` and let Members 2 and 4 call it.

## Architecture (agreed direction)

```
parent page (trusted app UI)
└── <iframe sandbox="allow-scripts" srcdoc="...">
    └── <meta CSP: default-src 'none'; ...>
        ├── JavaScript: Blob Web Worker (no DOM, no cookies, no network)
        ├── Python: Pyodide (WASM) in the iframe
        ├── C: Clang/LLVM → WASM, compile then run in the iframe
        └── PHP: php-wasm in the iframe
```

Key rules:

- `sandbox="allow-scripts"` **only** – never `allow-same-origin`, never
  `allow-top-navigation`. The iframe gets an opaque origin, so it cannot read
  the app's cookies, session, or DOM.
- CSP in the iframe: `default-src 'none'; script-src 'unsafe-inline' blob:;
  worker-src blob:; connect-src 'none'`.
- **Every engine needs assets.** Self-host Pyodide, the C toolchain and
  php-wasm under `public/assets/vendor/` rather than allowing a CDN, so the CSP
  can stay strict. Allowlist only those paths in `script-src`/`connect-src`
  (plus `wasm-unsafe-eval` where WASM is instantiated), then lock
  `fetch`/`XMLHttpRequest`/`WebSocket` before running user code.
- **No engine code is written by the team.** These are prebuilt WASM artifacts;
  we only load, sandbox, capture output, and enforce limits.
- Pass user code with `postMessage` (or a Blob worker script) – never string
  concatenate it into HTML.
- Validate messages from the iframe (nonce per run); ignore anything else.
- Capture stdout/stderr, `console.*`, compiler diagnostics and uncaught errors.
- Enforce the 16 KB cap in the engine wrapper **and** in the parent, truncating
  with `\n... [output truncated at 16 KB]`.
- Output goes into the page with `textContent` / `createTextNode` – never
  `innerHTML`.
- Timeout: 5000 ms then terminate the worker / recreate the iframe. Stop does
  the same. Engines reload on the next run.
- Lazy-load engines per language and show a loading state. The 5 s timeout
  starts when user code starts, not when the engine loads.
- Login is required to run: the Run button is only rendered for logged-in
  users (server-side), and the runner page requires a session.

## JavaScript runner

- [ ] Standalone page: textarea, language select, Run, Stop, output panel.
- [ ] Sandboxed iframe + Blob worker + message protocol.
- [ ] Console/error capture, output cap, 5 s timeout, Stop.
- [ ] `Runner.run()` API as agreed in `docs/team/README.md`.

## Python runner

- [ ] Vendor Pyodide locally; loader, first-run loading state, error state.
- [ ] Python output capture (`stdout`/`stderr` redirect through Pyodide).
- [ ] Timeout/stop for Python by iframe recreation.

## C runner

- [ ] Vendor the Clang/LLVM WASM toolchain locally.
- [ ] Compile user C to a WASM module inside the sandbox; show compiler errors
      as plain text.
- [ ] Run the module and capture its output.
- [ ] Timeout covers compile **and** run; Stop kills both.

## PHP runner

- [ ] Vendor php-wasm locally.
- [ ] Capture PHP output (`echo`, warnings) and errors as plain text.
- [ ] Disable network wrappers and any process execution functions before
      running user code.
- [ ] Timeout/stop by iframe recreation.

## Integration and hardening

- [ ] Wire Run into feed post cards (Member 2 provides the UI hook).
- [ ] Wire Run into DM snippet messages (Member 4).
- [ ] Adversarial pass (see checklist) and fix findings.
- [ ] Output/share flow: expose the final output string for **Share output**.
- [ ] Snippet size cap (agree with Member 2, e.g. 20 KB) enforced in the UI.
- [ ] Re-run the full checklist on the deployed site, in Firefox and Chrome.
- [ ] Document limits and known trade-offs in `docs/runner-security.md`.

## Definition of done

- [ ] JavaScript, Python, C and PHP all run and show output in the feed and in DMs.
- [ ] Infinite loops stop at ~5 s; Stop works; the next run still works.
- [ ] Output over 16 KB is truncated with the marker.
- [ ] No test can reach the network, the app DOM, cookies, or localStorage.
- [ ] Output is always plain text.

## Adversarial checklist

Run each snippet and record the result:

| Attack | Expected |
| --- | --- |
| `while (true) {}` (JS) | terminated after 5 s, Stop also works |
| `while (true) console.log('x')` | terminated, output capped |
| `fetch('https://example.com')` | blocked (CSP), error shown as text |
| `new WebSocket('wss://example.com')` | blocked |
| `document.cookie` / `parent.document` | undefined / blocked |
| `window.top.location = 'https://x'` | blocked (no top navigation) |
| `postMessage({fake: true}, '*')` on parent | ignored (nonce check) |
| `'<img src=x onerror=alert(1)>'` printed | shown as text |
| Python `import js; js.fetch(...)` | blocked |
| Python `open('/etc/passwd')` | Pyodide virtual FS only |
| Python infinite loop | iframe recreated, next run works |
| C `#include <stdio.h>` + infinite loop | terminated, next run works |
| C opening a socket / shelling out | no syscalls, blocked |
| PHP `file_get_contents('https://example.com')` | blocked |
| PHP `shell_exec('curl ...')` | disabled |
| PHP `while (true) {}` | terminated, next run works |
| Syntax error in any language | friendly error, no crash |

## Coordination notes

- Publish `Runner.run()` early so Members 2 and 4 can stub their UI.
- Agree with Member 2 on the snippet size cap and with Member 4 on how the
  output string is returned for **Share output**.
- Engine bundles are large: load one language at a time and cache it for the
  session.
