/**
 * REPLy sandbox harness (Member 3).
 *
 * This file runs INSIDE the sandboxed iframe created by runner.js:
 *
 *   <iframe sandbox="allow-scripts" srcdoc="...">
 *
 * It has an opaque origin. It cannot read the app's DOM, cookies or
 * localStorage, and the CSP in the srcdoc document blocks all network access
 * except the self-hosted engine assets.
 *
 * Protocol (all messages carry the per-run nonce):
 *
 *   parent -> sandbox : { type: 'init', nonce, language, code }
 *   sandbox -> parent : { type: 'started' }
 *                       { type: 'output', text }
 *                       { type: 'done' }
 *                       { type: 'error', message }
 *
 * The parent enforces the 5 s timeout and the Stop button by destroying this
 * iframe, which also terminates any worker or WASM instance inside it.
 *
 * The user's code is never interpolated into HTML: it is passed through
 * postMessage and, for JavaScript, embedded into a Blob worker script.
 */
(function () {
    'use strict';

    var MAX_OUTPUT_BYTES = 16 * 1024;
    var TRUNCATION_MARKER = '\n... [output truncated at 16 KB]';
    var ORIGIN = (function () {
        var script = document.currentScript;
        if (!script || !script.src) {
            return window.location.origin;
        }
        try {
            return new URL(script.src).origin;
        } catch (error) {
            return window.location.origin;
        }
    })();

    var encoder = new TextEncoder();

    var state = {
        nonce: null,
        started: false,
        truncated: false,
        remaining: MAX_OUTPUT_BYTES,
        worker: null,
        workerUrl: null,
    };

    // Messaging and output capture

    function post(type, payload) {
        var message = { nonce: state.nonce, type: type };
        if (payload) {
            Object.keys(payload).forEach(function (key) {
                message[key] = payload[key];
            });
        }
        window.parent.postMessage(message, '*');
    }

    function utf8Length(text) {
        return encoder.encode(text).length;
    }

    function sliceToBytes(text, maxBytes) {
        if (maxBytes <= 0) {
            return '';
        }
        var low = 0;
        var high = text.length;
        while (low < high) {
            var middle = Math.ceil((low + high) / 2);
            if (utf8Length(text.slice(0, middle)) <= maxBytes) {
                low = middle;
            } else {
                high = middle - 1;
            }
        }
        return text.slice(0, low);
    }

    /** Send output to the parent, capped at 16 KB of UTF-8. */
    function emit(text) {
        if (state.truncated) {
            return;
        }
        text = String(text);
        var size = utf8Length(text);
        if (size > state.remaining) {
            text = sliceToBytes(text, state.remaining) + TRUNCATION_MARKER;
            state.remaining = 0;
            state.truncated = true;
        } else {
            state.remaining -= size;
        }
        post('output', { text: text });
    }

    function reportError(error) {
        var message = error && error.message ? error.message : String(error);
        emit(message + '\n');
    }

    // Network lock (defence in depth on top of the CSP)

    function lockNetwork() {
        var blocked = function () {
            throw new Error('Network access is disabled in the REPLy sandbox.');
        };

        try {
            window.fetch = function () {
                return Promise.reject(new Error('Network access is disabled in the REPLy sandbox.'));
            };
            window.XMLHttpRequest = blocked;
            window.WebSocket = blocked;
            window.EventSource = blocked;
            window.importScripts = blocked;
            if (window.navigator && window.navigator.sendBeacon) {
                window.navigator.sendBeacon = function () {
                    return false;
                };
            }
        } catch (error) {
            // Read-only globals: the CSP is still the real barrier.
        }
    }

    // JavaScript: Blob Web Worker

    function workerSource(code) {
        return [
            "'use strict';",
            "var LIMIT = 16384;",
            "var sent = 0;",
            "var truncated = false;",
            "function format(value) {",
            "  if (typeof value === 'string') return value;",
            "  if (value instanceof Error) return value.stack || (value.name + ': ' + value.message);",
            "  try {",
            "    var seen = new WeakSet();",
            "    var json = JSON.stringify(value, function (key, item) {",
            "      if (typeof item === 'object' && item !== null) {",
            "        if (seen.has(item)) return '[Circular]';",
            "        seen.add(item);",
            "      }",
            "      if (typeof item === 'bigint') return String(item) + 'n';",
            "      return item;",
            "    });",
            "    return json === undefined ? String(value) : json;",
            "  } catch (error) {",
            "    return String(value);",
            "  }",
            "}",
            "function emit(text) {",
            "  if (truncated) return;",
            "  text = String(text);",
            "  var remaining = LIMIT - sent;",
            "  if (text.length > remaining) {",
            "    text = text.slice(0, remaining) + '\\n... [output truncated at 16 KB]';",
            "    truncated = true;",
            "  }",
            "  sent += text.length;",
            "  postMessage({ reply: 'output', text: text });",
            "}",
            "function emitLine(args) {",
            "  emit(args.map(format).join(' ') + '\\n');",
            "}",
            "['log', 'info', 'debug', 'trace'].forEach(function (name) {",
            "  console[name] = function () { emitLine(Array.prototype.slice.call(arguments)); };",
            "});",
            "console.warn = function () { emitLine(Array.prototype.slice.call(arguments)); };",
            "console.error = function () { emitLine(Array.prototype.slice.call(arguments)); };",
            "function reportError(error) { emit(format(error) + '\\n'); }",
            "self.addEventListener('error', function (event) { reportError(event.error || event.message); });",
            "self.addEventListener('unhandledrejection', function (event) { reportError(event.reason); });",
            "(async function () {",
            "  try {",
            code,
            "  } catch (error) {",
            "    reportError(error);",
            "  }",
            "})().then(",
            "  function () { postMessage({ reply: 'done' }); },",
            "  function (error) { reportError(error); postMessage({ reply: 'done' }); }",
            ");",
        ].join('\n');
    }

    function finishWorker() {
        if (state.worker) {
            state.worker.terminate();
            state.worker = null;
        }
        if (state.workerUrl) {
            URL.revokeObjectURL(state.workerUrl);
            state.workerUrl = null;
        }
    }

    function runJavaScript(code) {
        var blob = new Blob([workerSource(code)], { type: 'text/javascript' });
        state.workerUrl = URL.createObjectURL(blob);
        state.worker = new Worker(state.workerUrl);

        post('started');

        state.worker.onmessage = function (event) {
            var data = event.data || {};
            if (data.reply === 'output') {
                emit(data.text);
            } else if (data.reply === 'done') {
                finishWorker();
                post('done');
            }
        };

        state.worker.onerror = function (event) {
            emit(String(event.message || 'Script error') + '\n');
            finishWorker();
            post('done');
            event.preventDefault();
        };
    }

    // Shared helpers for the WASM engines

    function loadScript(url) {
        return new Promise(function (resolve, reject) {
            var script = document.createElement('script');
            script.src = url;
            script.onload = function () {
                resolve();
            };
            script.onerror = function () {
                reject(new Error('Could not load engine asset: ' + url));
            };
            document.head.appendChild(script);
        });
    }

    function missingEngine(name, path) {
        return new Error(
            'The ' + name + ' engine is not installed. ' +
            'Add the prebuilt WASM build under ' + path + ' (see public/assets/vendor/README.md).'
        );
    }

    // Python: Pyodide

    function runPython(code) {
        var pyodideUrl = ORIGIN + '/assets/vendor/pyodide/';

        post('loading');

        var load = typeof window.loadPyodide === 'function'
            ? Promise.resolve()
            : loadScript(pyodideUrl + 'pyodide.js');

        return load.then(function () {
            if (typeof window.loadPyodide !== 'function') {
                throw missingEngine('Python (Pyodide)', 'public/assets/vendor/pyodide/');
            }
            return window.loadPyodide({ indexURL: pyodideUrl });
        }).then(function (pyodide) {
            pyodide.setStdout({ batched: function (line) { emit(line + '\n'); } });
            pyodide.setStderr({ batched: function (line) { emit(line + '\n'); } });
            lockNetwork();
            post('started');
            return pyodide.runPythonAsync(code).catch(function (error) {
                reportError(error);
            });
        }).then(function () {
            post('done');
        });
    }

    // C: Clang/LLVM -> WASM (prebuilt @live-codes/clang-wasm runtime)

    function runC(code) {
        post('loading');
        var base = ORIGIN + '/assets/vendor/c/';
        var load = window.clangWasm
            ? Promise.resolve()
            : loadScript(base + 'clang-wasm.global.js');

        return load.then(function () {
            if (!window.clangWasm || typeof window.clangWasm.createCompiler !== 'function') {
                throw missingEngine('C (Clang/LLVM)', 'public/assets/vendor/c/');
            }
            return window.clangWasm.createCompiler('c', { baseUrl: base });
        }).then(function (compiler) {
            post('started');
            return compiler.run(code).then(function (result) {
                if (result.errors && result.errors.length) {
                    emit(result.errors.join('\n') + '\n');
                }
                if (result.output) {
                    emit(result.output);
                }
                if (result.exitCode !== null && result.exitCode !== 0
                    && !(result.errors && result.errors.length)) {
                    emit('\n[process exited with status ' + result.exitCode + ']\n');
                }
                compiler.dispose();
            });
        }).then(function () {
            post('done');
        });
    }

    // PHP: php-wasm

    // Web Locks is unavailable in an opaque-origin iframe. Everything here
    // runs on one thread, so a promise-chain mutex is enough.
    function installLockShim() {
        var queue = Promise.resolve();
        var shim = {
            request: function (name, options, callback) {
                if (typeof options === 'function') {
                    callback = options;
                    options = {};
                }
                if (typeof callback !== 'function') {
                    return Promise.resolve();
                }
                var run = queue.then(function () {
                    return callback({ name: name, mode: (options && options.mode) || 'exclusive' });
                });
                queue = run.then(function () {}, function () {});
                return run;
            },
            query: function () {
                return Promise.resolve({ held: [], pending: [] });
            },
        };

        try {
            Object.defineProperty(window.navigator, 'locks', { value: shim, configurable: true });
        } catch (error) {
            // If this fails the runtime reports it; the CSP still contains the code.
        }
    }

    function runPhp(code) {
        var base = ORIGIN + '/assets/vendor/php-wasm/';
        post('loading');
        installLockShim();
        // Snippets are PHP code, not HTML templates: default to PHP mode.
        var source = code.indexOf('<?') === -1 ? '<?php\n' + code : code;
        var ini = [
            'allow_url_fopen=0',
            'allow_url_include=0',
            'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_create,shell_exec,exec,system,passthru,proc_open,popen',
        ].join('\n');

        return import(base + 'PhpWeb.mjs').catch(function () {
            throw missingEngine('PHP (php-wasm)', 'public/assets/vendor/php-wasm/');
        }).then(function (module) {
            var PhpWeb = module.PhpWeb || (module.default && module.default.PhpWeb);
            if (typeof PhpWeb !== 'function') {
                throw missingEngine('PHP (php-wasm)', 'public/assets/vendor/php-wasm/');
            }
            var php = new PhpWeb({ ini: ini });
            php.addEventListener('output', function (event) {
                emit((event.detail || []).join(''));
            });
            php.addEventListener('error', function (event) {
                emit((event.detail || []).join(''));
            });
            return php.run(source).then(function (result) {
                if (result !== undefined && result !== null && String(result) !== '') {
                    emit(String(result));
                }
            });
        }).then(function () {
            post('done');
        });
    }

    // Entry point

    function start(language, code) {
        switch (language) {
            case 'javascript':
                return runJavaScript(code);
            case 'python':
                return runPython(code);
            case 'c':
                return runC(code);
            case 'php':
                return runPhp(code);
            default:
                throw new Error('Unsupported language: ' + String(language));
        }
    }

    window.addEventListener('message', function (event) {
        if (event.source !== window.parent) {
            return;
        }
        var data = event.data;
        if (!data || data.type !== 'init' || state.started) {
            return;
        }
        if (typeof data.nonce !== 'string' || typeof data.code !== 'string') {
            return;
        }

        state.nonce = data.nonce;
        state.started = true;

        try {
            Promise.resolve(start(data.language, data.code)).catch(function (error) {
                reportError(error);
                post('done');
            });
        } catch (error) {
            reportError(error);
            post('done');
        }
    });
})();
