# Member 3 – Runner & Sandbox

This is the security-critical module. Strangers' code will run in other
people's browsers, so build it standalone first, test it adversarially, and
only then wire it into the feed and DMs.

## Mission

One shared in-browser runner for **JavaScript** and **Python**: run on click,
inside an isolated sandbox, with no network, a 5 s timeout, a Stop button, and
output capped at 16 KB and rendered as plain text.

## You own

```
public/assets/js/runner.js      the shared module (contract: Runner.run)
public/runner.php or view      standalone test page (before integration)
public/assets/vendor/pyodide/  self-hosted Pyodide build (recommended)
docs/runner-security.md        threat notes + test cases
```

Do not touch feed/DM views; expose `Runner.run()` and let Members 2 and 4 call it.

## Architecture (agreed direction)

```
parent page (trusted app UI)
└── <iframe sandbox="allow-scripts" srcdoc="...">
    └── <meta CSP: default-src 'none'; ...>
        ├── JavaScript: Blob Web Worker (no DOM, no cookies, no network)
        └── Python: Pyodide (WASM) in the iframe
```

Key rules:

- `sandbox="allow-scripts"` **only** – never `allow-same-origin`, never
  `allow-top-navigation`. The iframe gets an opaque origin, so it cannot read
  the app's cookies, session, or DOM.
- CSP in the iframe: `default-src 'none'; script-src 'unsafe-inline' blob:;
  worker-src blob:; connect-src 'none'`.
- **Python needs Pyodide assets.** Self-host them under
  `public/assets/vendor/pyodide/` rather than allowing a CDN, so the CSP can
  stay strict. Allowlist only that path in `script-src`/`connect-src` for the
  Python iframe, then lock `fetch`/`XMLHttpRequest`/`WebSocket` before running
  user code.
- Pass user code with `postMessage` (or a Blob worker script) – never string
  concatenate it into HTML.
- Validate messages from the iframe (nonce per run); ignore anything else.
- Capture `console.log/info/warn/error` and uncaught errors in the worker.
- Enforce the 16 KB cap in the worker **and** in the parent, truncating with
  `\n... [output truncated at 16 KB]`.
- Output goes into the page with `textContent` / `createTextNode` – never
  `innerHTML`.
- Timeout: 5000 ms then `worker.terminate()`. Stop button does the same.
  Python (main-thread Pyodide) cannot be interrupted: destroy and recreate the
  iframe on timeout/stop; Pyodide reloads on the next run.
- Login is required to run: the Run button is only rendered for logged-in
  users (server-side), and the runner page requires a session.

## JavaScript runner

- [ ] Standalone page: textarea, language select, Run, Stop, output panel.
- [ ] Sandboxed iframe + Blob worker + message protocol.
- [ ] Console/error capture, output cap, 5 s timeout, Stop.
- [ ] `Runner.run()` API as agreed in `docs/team/README.md`.

## Python and integration

- [ ] Vendor Pyodide locally; loader, first-run loading state, error state.
- [ ] Python output capture (`stdout`/`stderr` redirect through Pyodide).
- [ ] Wire Run into feed post cards (Member 2 provides the UI hook).
- [ ] Timeout/stop for Python by iframe recreation.

## DMs and hardening

- [ ] Wire Run into DM snippet messages.
- [ ] Adversarial pass (see checklist) and fix findings.
- [ ] Output/share flow: expose the final output string so Member 4 can post it.
- [ ] Snippet size cap (agree with Member 2, e.g. 20 KB) enforced in the UI.

## Verification

- [ ] Re-run the full checklist on the deployed site, in Firefox and Chrome.
- [ ] Document limits and known trade-offs in `docs/runner-security.md`.

## Definition of done

- [ ] JS and Python both run and show output in the feed and in DMs.
- [ ] Infinite loop stops at ~5 s; Stop works; the next run still works.
- [ ] Output over 16 KB is truncated with the marker.
- [ ] No test can reach the network, the app DOM, cookies, or localStorage.
- [ ] Output is always plain text.

## Adversarial checklist

Run each snippet and record the result:

| Attack | Expected |
| --- | --- |
| `while (true) {}` | terminated after 5 s, Stop also works |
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
| Syntax error in JS/Python | friendly error, no crash |

## Coordination notes

- Publish `Runner.run()` early so Members 2 and 4 can stub their UI.
- Agree with Member 2 on the snippet size cap and with Member 4 on how the
  output string is returned for **Share output**.
- If Pyodide loading is slow, show a spinner and keep the timeout measured from
  the start of *user code*, not from loading.
