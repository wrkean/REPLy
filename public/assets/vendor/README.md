# Runner engine assets

The runner loads prebuilt WASM engines from this directory. **No engine code
is written by the team** – these are third-party builds that we vendor, sandbox
and drive from `public/assets/js/sandbox.js`.

Nothing here is committed except this README and the CORS config: the builds
are large, so each member installs them locally (and the deployment image
downloads them at build time).

## Why CORS matters

The runner iframe uses `sandbox="allow-scripts"` only, so it has an **opaque
origin**. Its requests for engine files are cross-origin requests, even though
they go to the same host. The server must therefore send:

```
Access-Control-Allow-Origin: *
```

for everything under `/assets/vendor/`. On Apache, `.htaccess` here does that.
The `php -S` dev router (`public/index.php`) streams these files with the
header, and the Render/Docker deployment must do the same (Member 4).
Classic `<script src>` loads work without CORS, but WASM/`fetch` and ES module
imports do not.

## Expected layout

### `pyodide/` – Python

Download a Pyodide release (e.g. from
<https://github.com/pyodide/pyodide/releases>) and unpack its `pyodide`
directory here:

```
pyodide/pyodide.js
pyodide/pyodide.asm.wasm
pyodide/python_stdlib.zip
pyodide/pyodide-lock.json
...
```

`sandbox.js` calls `loadPyodide({ indexURL })` with this directory.

### `c/` – C

Install the prebuilt `@live-codes/clang-wasm` runtime (Clang 22 + LLD compiled
to WebAssembly, with a `wasm32-wasi` sysroot):

```sh
npx --package @live-codes/clang-wasm clang-wasm-copy-assets public/assets/vendor/c
# then copy the IIFE build next to the assets:
# node_modules/@live-codes/clang-wasm/dist/clang-wasm.global.js
```

`clang-wasm.global.js` defines `self.clangWasm`; `sandbox.js` calls
`clangWasm.createCompiler('c', { baseUrl })` and `compiler.run(source)`, which
returns `{ stdout, stderr, output, errors, exitCode }`. The runtime executes
the compiled module through a WASI shim with no socket or process imports, so
user C code cannot reach the network even if the engine's own JS does.

### `php-wasm/` – PHP

Provide `php-web.mjs` (ES module) exporting `PhpWeb`:

```js
export class PhpWeb {
  constructor(options) {}      // options.locateFile(file) -> URL
  addEventListener(name, fn) {} // 'output' / 'error', event.detail = string[]
  run(code) {}                 // returns a Promise
}
```

This matches the `php-wasm` web build. `sandbox.js` imports it dynamically and
streams its output.

## Security notes

- Engines run inside the same sandboxed iframe as the user code, so a broken
  engine cannot reach the app's DOM, cookies or session.
- Keep the CSP in `runner.js` strict: only this origin for engine assets, no
  other `connect-src`.
- Never add `allow-same-origin` to the iframe to "fix" a CORS error. Add the
  CORS header instead.
