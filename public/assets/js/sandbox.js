/**
 * REPLy sandbox harness (Member 3).
 *
 * Runs INSIDE the sandboxed iframe created by runner.js:
 *
 *   <iframe sandbox="allow-scripts" srcdoc="...">
 *
 * The iframe has an opaque origin: it cannot read the app's DOM, cookies or
 * localStorage, and its CSP blocks all network access except the self-hosted
 * engine assets.
 *
 * Every language runs in a Web Worker inside this iframe. The worker keeps the
 * iframe's main thread responsive, so the parent can always destroy the iframe
 * on timeout or Stop - even when user code is in an infinite loop.
 *
 * Protocol (all messages carry the per-run nonce):
 *
 *   parent -> sandbox : { type: 'init', nonce, language, code }
 *   sandbox -> parent : { type: 'loading' }
 *                       { type: 'started' }
 *                       { type: 'output', text }
 *                       { type: 'done' }
 *                       { type: 'error', message }
 *
 * User code is never interpolated into HTML. JavaScript is embedded into a
 * Blob worker script; the WASM engines receive it through postMessage.
 */
(function () {
    'use strict';

    var MAX_OUTPUT_BYTES = 16 * 1024;
    var TRUNCATION_MARKER = '\n... [output truncated at 16 KB]';
    var PHP_INI = [
        'allow_url_fopen=0',
        'allow_url_include=0',
        'disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,socket_create,shell_exec,exec,system,passthru,proc_open,popen',
    ].join('\n');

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
        emit((error && error.message ? error.message : String(error)) + '\n');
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

    function startWorker(source) {
        var blob = new Blob([source], { type: 'text/javascript' });
        state.workerUrl = URL.createObjectURL(blob);
        state.worker = new Worker(state.workerUrl);
        return state.worker;
    }

    // JavaScript: Blob Web Worker.

    function workerSource() {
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
            "self.onmessage = function (event) {",
            "  var code = event.data && event.data.code;",
            "  if (typeof code !== 'string') return;",
            "  (async function () {",
            "    try {",
            "      await (0, eval)('(async function () {\\n' + code + '\\n})()');",
            "    } catch (error) {",
            "      if (error && error.name === 'SyntaxError') {",
            "        var lineCount = code.split('\\n').length;",
            "        var line = typeof error.lineNumber === 'number'",
            "          ? ' (line ' + Math.min(Math.max(1, error.lineNumber - 1), lineCount) + ')'",
            "          : '';",
            "        emit('SyntaxError: ' + error.message + line + '\\n');",
            "      } else {",
            "        reportError(error);",
            "      }",
            "    }",
            "  })().then(function () { postMessage({ reply: 'done' }); });",
            "};",
        ].join('\n');
    }

    function runJavaScript(code) {
        var worker = startWorker(workerSource());

        post('started');

        worker.onmessage = function (event) {
            var data = event.data || {};
            if (data.reply === 'output') {
                emit(data.text);
            } else if (data.reply === 'done') {
                finishWorker();
                post('done');
            }
        };

        worker.onerror = function (event) {
            emit(String(event.message || 'Script error') + '\n');
            finishWorker();
            post('done');
            event.preventDefault();
        };

        worker.postMessage({ code: code });
    }

    // WASM engines: Python (Pyodide), C (clang-wasm), PHP (php-wasm).

    var ENGINE_SOURCE = [
        "'use strict';",
        "var origin = '';",
        "var ini = '';",
        "self.onmessage = function (event) {",
        "  var data = event.data || {};",
        "  if (data.type !== 'run') return;",
        "  origin = data.origin;",
        "  ini = data.ini || '';",
        "  var task;",
        "  try {",
        "    if (data.language === 'python') task = runPython(data.code);",
        "    else if (data.language === 'c') task = runC(data.code);",
        "    else task = runPhp(data.source);",
        "  } catch (error) {",
        "    report(error);",
        "    self.postMessage({ type: 'done' });",
        "    return;",
        "  }",
        "  Promise.resolve(task).catch(report).then(function () {",
        "    self.postMessage({ type: 'done' });",
        "  });",
        "};",
        "function report(error) {",
        "  self.postMessage({ type: 'error', message: String(error && error.message ? error.message : error) });",
        "}",
        "function out(text) {",
        "  self.postMessage({ type: 'output', text: String(text) });",
        "}",
        "function lockNetwork() {",
        "  try {",
        "    self.fetch = function () { return Promise.reject(new Error('Network access is disabled in the REPLy sandbox.')); };",
        "    self.XMLHttpRequest = function () { throw new Error('Network access is disabled in the REPLy sandbox.'); };",
        "    self.WebSocket = function () { throw new Error('Network access is disabled in the REPLy sandbox.'); };",
        "    self.EventSource = function () { throw new Error('Network access is disabled in the REPLy sandbox.'); };",
        "  } catch (error) {}",
        "}",
        "function runPython(code) {",
        "  var base = origin + '/assets/vendor/pyodide/';",
        "  importScripts(base + 'pyodide.js');",
        "  return self.loadPyodide({ indexURL: base }).then(function (pyodide) {",
        "    pyodide.setStdout({ batched: function (line) { out(line + '\\n'); } });",
        "    pyodide.setStderr({ batched: function (line) { out(line + '\\n'); } });",
        "    lockNetwork();",
        "    self.postMessage({ type: 'started' });",
        "    return pyodide.runPythonAsync(code).catch(report);",
        "  });",
        "}",
        "function runC(code) {",
        "  var base = origin + '/assets/vendor/c/';",
        "  importScripts(base + 'clang-wasm.global.js');",
        "  if (!self.clangWasm || typeof self.clangWasm.createCompiler !== 'function') {",
        "    throw new Error('The C engine is not installed. See public/assets/vendor/README.md.');",
        "  }",
        "  return self.clangWasm.createCompiler('c', { baseUrl: base }).then(function (compiler) {",
        "    self.postMessage({ type: 'started' });",
        "    return compiler.run(code).then(function (result) {",
        "      if (result.errors && result.errors.length) {",
        "        out(result.errors.join('\\n') + '\\n');",
        "      }",
        "      if (result.output) {",
        "        out(result.output);",
        "      }",
        "      if (result.exitCode !== null && result.exitCode !== 0",
        "          && !(result.errors && result.errors.length)) {",
        "        out('\\n[process exited with status ' + result.exitCode + ']\\n');",
        "      }",
        "      compiler.dispose();",
        "    });",
        "  });",
        "}",
        "function installLockShim() {",
        "  var queue = Promise.resolve();",
        "  var shim = {",
        "    request: function (name, options, callback) {",
        "      if (typeof options === 'function') { callback = options; options = {}; }",
        "      if (typeof callback !== 'function') { return Promise.resolve(); }",
        "      var run = queue.then(function () {",
        "        return callback({ name: name, mode: (options && options.mode) || 'exclusive' });",
        "      });",
        "      queue = run.then(function () {}, function () {});",
        "      return run;",
        "    },",
        "    query: function () { return Promise.resolve({ held: [], pending: [] }); },",
        "  };",
        "  try {",
        "    Object.defineProperty(self.navigator, 'locks', { value: shim, configurable: true });",
        "  } catch (error) {}",
        "}",
        "function runPhp(source) {",
        "  var base = origin + '/assets/vendor/php-wasm/';",
        "  installLockShim();",
"  if (typeof self.document === 'undefined') {",
"    self.document = {",
"      currentScript: null,",
"      getElementById: function () { return null; },",
"      querySelector: function () { return null; },",
"      createElement: function () { return {}; },",
"      addEventListener: function () {},",
"      removeEventListener: function () {},",
"      body: { style: {}, appendChild: function () {}, removeChild: function () {} },",
"      documentElement: { style: {} },",
"      fullscreenEnabled: false,",
"      fullscreenElement: null,",
"    };",
"  }",
"  if (typeof self.window === 'undefined') self.window = self;",
"  if (typeof self.screen === 'undefined') self.screen = { width: 0, height: 0, orientation: null };",
        // Firefox fails to fetch a whole static module graph from a Blob worker, but
        // explicit dynamic imports of the same modules work, so preload them.
        "  var deps = ['_Event.mjs', 'fsOps.mjs', 'OutputBuffer.mjs', 'resolveDependencies.mjs', 'webTransactions.mjs', 'PhpBase.mjs', 'PhpWebBase.mjs'];",
        "  return Promise.all(deps.map(function (name) { return import(base + name); })).then(function () { return import(base + 'PhpWeb.mjs'); }).then(function (module) {",
        "    var PhpWeb = module.PhpWeb || (module.default && module.default.PhpWeb);",
        "    if (typeof PhpWeb !== 'function') {",
        "      throw new Error('The PHP engine is not installed. See public/assets/vendor/README.md.');",
        "    }",
        "    var php = new PhpWeb({ ini: ini });",
        "    php.addEventListener('output', function (event) { out((event.detail || []).join('')); });",
        "    php.addEventListener('error', function (event) { out((event.detail || []).join('')); });",
        "    self.postMessage({ type: 'started' });",
        "    return php.run(source);",
        "  });",
        "}",
    ].join('\n');

    function runWasmEngine(language, code) {
        var worker = startWorker(ENGINE_SOURCE);

        post('loading');

        worker.onmessage = function (event) {
            var data = event.data || {};
            if (data.type === 'started') {
                post('started');
            } else if (data.type === 'output') {
                emit(data.text);
            } else if (data.type === 'error') {
                emit(String(data.message) + '\n');
            } else if (data.type === 'done') {
                finishWorker();
                post('done');
            }
        };

        worker.onerror = function (event) {
            emit(String(event.message || 'Engine error') + '\n');
            finishWorker();
            post('done');
            event.preventDefault();
        };

        worker.postMessage({
            type: 'run',
            language: language,
            code: code,
            source: language === 'php'
                ? (code.indexOf('<?') === -1 ? '<?php\n' + code : code)
                : code,
            ini: PHP_INI,
            origin: ORIGIN,
        });
    }

    function start(language, code) {
        if (language === 'javascript') {
            runJavaScript(code);
            return;
        }
        if (language === 'python' || language === 'c' || language === 'php') {
            runWasmEngine(language, code);
            return;
        }
        throw new Error('Unsupported language: ' + String(language));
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
            start(data.language, data.code);
        } catch (error) {
            reportError(error);
            post('done');
        }
    });
})();
