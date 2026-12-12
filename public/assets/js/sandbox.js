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

    // ---------------------------------------------------------------------
    // Messaging and output capture
    // ---------------------------------------------------------------------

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

    // ---------------------------------------------------------------------
    // Network lock (defence in depth on top of the CSP)
    // ---------------------------------------------------------------------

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

    // ---------------------------------------------------------------------
    // JavaScript: Blob Web Worker
    // ---------------------------------------------------------------------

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

    // ---------------------------------------------------------------------
    // Shared helpers for the WASM engines
    // ---------------------------------------------------------------------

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

    // ---------------------------------------------------------------------
    // Python: Pyodide
    // ---------------------------------------------------------------------

    function runPython(code) {
        var pyodideUrl = ORIGIN + '/assets/vendor/pyodide/';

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

    // ---------------------------------------------------------------------
    // C: Clang/LLVM -> WASM, then a minimal WASI runtime
    // ---------------------------------------------------------------------

    function decode(bytes) {
        return new TextDecoder('utf-8', { fatal: false }).decode(bytes);
    }

    function createWasi(getMemory) {
        var ERRNO_SUCCESS = 0;
        var ERRNO_BADF = 8;
        var ERRNO_NOSYS = 52;

        function exitError(code) {
            var error = new Error('Program exited with status ' + code);
            error.exitCode = code;
            return error;
        }

        return {
            proc_exit: function (code) {
                throw exitError(code);
            },
            fd_write: function (fd, iovs, iovsLen, nwritten) {
                var memory = getMemory();
                if (!memory) {
                    return ERRNO_BADF;
                }
                var view = new DataView(memory.buffer);
                var bytes = new Uint8Array(memory.buffer);
                var written = 0;
                var parts = [];
                for (var index = 0; index < iovsLen; index++) {
                    var pointer = view.getUint32(iovs + index * 8, true);
                    var length = view.getUint32(iovs + index * 8 + 4, true);
                    parts.push(decode(bytes.subarray(pointer, pointer + length)));
                    written += length;
                }
                emit(parts.join(''));
                view.setUint32(nwritten, written, true);
                return ERRNO_SUCCESS;
            },
            fd_fdstat_get: function (fd, pointer) {
                var memory = getMemory();
                if (!memory) {
                    return ERRNO_BADF;
                }
                var view = new DataView(memory.buffer);
                // filetype 2 = character device; flags and rights stay zero.
                view.setUint8(pointer, 2);
                return ERRNO_SUCCESS;
            },
            fd_close: function () {
                return ERRNO_SUCCESS;
            },
            fd_seek: function () {
                return ERRNO_BADF;
            },
            fd_read: function () {
                return ERRNO_BADF;
            },
            fd_fdstat_set_flags: function () {
                return ERRNO_SUCCESS;
            },
            path_open: function () {
                return ERRNO_BADF;
            },
            args_sizes_get: function (argc, argvBufSize) {
                var memory = getMemory();
                var view = new DataView(memory.buffer);
                view.setUint32(argc, 1, true);
                view.setUint32(argvBufSize, 5, true);
                return ERRNO_SUCCESS;
            },
            args_get: function (argv, argvBuf) {
                var memory = getMemory();
                var view = new DataView(memory.buffer);
                var bytes = new Uint8Array(memory.buffer);
                view.setUint32(argv, argvBuf, true);
                bytes.set([109, 97, 105, 110, 0], argvBuf); // "main\0"
                return ERRNO_SUCCESS;
            },
            environ_sizes_get: function (count, size) {
                var memory = getMemory();
                var view = new DataView(memory.buffer);
                view.setUint32(count, 0, true);
                view.setUint32(size, 0, true);
                return ERRNO_SUCCESS;
            },
            environ_get: function () {
                return ERRNO_SUCCESS;
            },
            clock_time_get: function (clockId, precision, timePointer) {
                var memory = getMemory();
                var view = new DataView(memory.buffer);
                var nanoseconds = BigInt(Date.now()) * 1000000n;
                if (typeof view.setBigUint64 === 'function') {
                    view.setBigUint64(timePointer, nanoseconds, true);
                } else {
                    view.setUint32(timePointer, Number(nanoseconds & 0xffffffffn), true);
                    view.setUint32(timePointer + 4, Number(nanoseconds >> 32n), true);
                }
                return ERRNO_SUCCESS;
            },
            random_get: function (pointer, length) {
                var memory = getMemory();
                var bytes = new Uint8Array(memory.buffer, pointer, length);
                window.crypto.getRandomValues(bytes);
                return ERRNO_SUCCESS;
            },
            poll_oneoff: function () {
                return ERRNO_NOSYS;
            },
            proc_raise: function () {
                return ERRNO_SUCCESS;
            },
            sched_yield: function () {
                return ERRNO_SUCCESS;
            },
        };
    }

    function runWasm(wasmBytes) {
        var instance = null;
        var wasi = createWasi(function () {
            return instance ? instance.exports.memory : null;
        });

        return WebAssembly.instantiate(wasmBytes, {
            wasi_snapshot_preview1: wasi,
        }).then(function (result) {
            instance = result.instance;
            if (typeof instance.exports._start !== 'function') {
                throw new Error('The compiled module is not a WASI command (missing _start).');
            }
            try {
                instance.exports._start();
            } catch (error) {
                if (error && typeof error.exitCode === 'number') {
                    if (error.exitCode !== 0) {
                        emit('\n[process exited with status ' + error.exitCode + ']\n');
                    }
                    return;
                }
                throw error;
            }
        });
    }

    function runC(code) {
        var load = window.ReplyClang
            ? Promise.resolve()
            : loadScript(ORIGIN + '/assets/vendor/c/reply-clang.js');

        return load.then(function () {
            if (!window.ReplyClang || typeof window.ReplyClang.compile !== 'function') {
                throw missingEngine('C (Clang/LLVM)', 'public/assets/vendor/c/');
            }
            post('started');
            return window.ReplyClang.compile(code);
        }).then(function (compiled) {
            if (compiled.diagnostics) {
                emit(compiled.diagnostics);
            }
            if (!compiled.wasm) {
                return;
            }
            lockNetwork();
            return runWasm(compiled.wasm);
        }).then(function () {
            post('done');
        });
    }

    // ---------------------------------------------------------------------
    // PHP: php-wasm
    // ---------------------------------------------------------------------

    function runPhp(code) {
        var base = ORIGIN + '/assets/vendor/php-wasm/';

        lockNetwork();

        return import(base + 'php-web.mjs').then(function (module) {
            var PhpWeb = module.PhpWeb || (module.default && module.default.PhpWeb);
            if (typeof PhpWeb !== 'function') {
                throw missingEngine('PHP (php-wasm)', 'public/assets/vendor/php-wasm/');
            }
            var php = new PhpWeb({
                locateFile: function (file) {
                    return base + file;
                },
            });
            php.addEventListener('output', function (event) {
                emit((event.detail || []).join('\n') + '\n');
            });
            php.addEventListener('error', function (event) {
                emit((event.detail || []).join('\n') + '\n');
            });
            return php.run(code).then(function (result) {
                if (result !== undefined && result !== null && String(result) !== '') {
                    emit(String(result));
                }
            });
        }).then(function () {
            post('done');
        });
    }

    // ---------------------------------------------------------------------
    // Entry point
    // ---------------------------------------------------------------------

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
