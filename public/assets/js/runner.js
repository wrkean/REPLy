/**
 * REPLy shared in-browser runner (Member 3).
 *
 * Contract (see docs/team/README.md):
 *
 *   Runner.run({ language, code, output, onState })
 *     -> Promise<{ output: string, timedOut: boolean, stopped: boolean }>
 *   Runner.stop()
 *
 * Every run gets a fresh sandboxed iframe:
 *
 *   <iframe sandbox="allow-scripts" srcdoc="...">
 *
 * `allow-scripts` only: the iframe gets an opaque origin, so it cannot touch
 * the app's DOM, cookies, session or localStorage. The CSP inside the iframe
 * blocks all network access except the self-hosted engine assets. The user's
 * code is passed with postMessage, never concatenated into HTML.
 *
 * The 5 s timeout starts when the engine reports that user code is running,
 * and it (like Stop) destroys the iframe, terminating any worker or WASM
 * engine inside it. Output is capped at 16 KB in the sandbox and again here,
 * and is only ever appended as plain text.
 */
window.Runner = (function () {
    'use strict';

    var MAX_OUTPUT_BYTES = 16 * 1024;
    var TIMEOUT_MS = 5000;
    var ENGINE_LOAD_TIMEOUT_MS = 120000;
    var TRUNCATION_MARKER = '\n... [output truncated at 16 KB]';
    var SANDBOX_SCRIPT = '/assets/js/sandbox.js';
    var LANGUAGES = ['javascript', 'python', 'c', 'php'];

    var encoder = new TextEncoder();
    var active = null;

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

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

    function nonce() {
        var bytes = new Uint8Array(16);
        window.crypto.getRandomValues(bytes);
        return Array.prototype.map.call(bytes, function (byte) {
            return ('0' + byte.toString(16)).slice(-2);
        }).join('');
    }

    function escapeAttribute(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    /**
     * The sandbox document. The only interpolated values are our own origin
     * and the sandbox script path - never user code.
     */
    function sandboxDocument() {
        var origin = window.location.origin;
        var csp = [
            "default-src 'none'",
            "script-src " + origin + " blob:",
            "worker-src blob:",
            "connect-src " + origin,
            "style-src 'none'",
            "img-src 'none'",
            "font-src 'none'",
            "media-src 'none'",
            "object-src 'none'",
            "frame-src 'none'",
            "base-uri 'none'",
            "form-action 'none'",
        ].join('; ');

        return '<!doctype html><html><head><meta charset="utf-8">'
            + '<meta http-equiv="Content-Security-Policy" content="' + escapeAttribute(csp) + '">'
            + '</head><body>'
            + '<script src="' + escapeAttribute(origin + SANDBOX_SCRIPT) + '"><\/script>'
            + '</body></html>';
    }

    // ---------------------------------------------------------------------
    // A single run
    // ---------------------------------------------------------------------

    function Run(settings) {
        this.language = settings.language;
        this.code = settings.code;
        this.output = settings.output;
        this.onState = settings.onState;

        this.nonce = nonce();
        this.text = '';
        this.remaining = MAX_OUTPUT_BYTES;
        this.truncated = false;
        this.settled = false;
        this.frame = null;
        this.timer = null;
        this.resolve = null;
        this.result = { output: '', timedOut: false, stopped: false };
    }

    Run.prototype.start = function () {
        var self = this;
        this.notify('running');

        return new Promise(function (resolve) {
            self.resolve = resolve;
            self.createFrame();
            self.timer = setTimeout(function () {
                self.fail('The engine did not finish loading. Check that the engine assets are installed.', false);
            }, ENGINE_LOAD_TIMEOUT_MS);
        });
    };

    Run.prototype.notify = function (state) {
        if (typeof this.onState === 'function') {
            try {
                this.onState(state);
            } catch (error) {
                // A broken UI callback must not break the run.
            }
        }
    };

    Run.prototype.createFrame = function () {
        var self = this;
        var frame = document.createElement('iframe');

        frame.setAttribute('sandbox', 'allow-scripts');
        frame.setAttribute('aria-hidden', 'true');
        frame.setAttribute('tabindex', '-1');
        frame.setAttribute('title', 'Code execution sandbox');
        frame.style.display = 'none';
        frame.srcdoc = sandboxDocument();

        this.onMessage = function (event) {
            self.handleMessage(event);
        };
        window.addEventListener('message', this.onMessage);

        frame.addEventListener('load', function () {
            if (self.settled || !frame.contentWindow) {
                return;
            }
            frame.contentWindow.postMessage({
                type: 'init',
                nonce: self.nonce,
                language: self.language,
                code: self.code,
            }, '*');
        });

        this.frame = frame;
        document.body.appendChild(frame);
    };

    Run.prototype.handleMessage = function (event) {
        var self = this;
        if (this.settled || !this.frame || event.source !== this.frame.contentWindow) {
            return;
        }
        var data = event.data;
        if (!data || data.nonce !== this.nonce) {
            return;
        }

        switch (data.type) {
            case 'started':
                // The 5 s limit starts when user code starts, not when the
                // engine loads.
                clearTimeout(this.timer);
                this.timer = setTimeout(function () {
                    self.cancel('timedout');
                }, TIMEOUT_MS);
                break;
            case 'output':
                this.append(typeof data.text === 'string' ? data.text : '');
                break;
            case 'done':
                this.finish();
                break;
            case 'error':
                this.append(String(data.message || 'Unknown sandbox error') + '\n');
                this.finish();
                break;
            default:
                break;
        }
    };

    Run.prototype.append = function (text) {
        if (this.truncated || text === '') {
            return;
        }
        var size = utf8Length(text);
        if (size > this.remaining) {
            text = sliceToBytes(text, this.remaining) + TRUNCATION_MARKER;
            this.remaining = 0;
            this.truncated = true;
        } else {
            this.remaining -= size;
        }

        this.text += text;

        if (this.output) {
            // Plain text only - never innerHTML.
            this.output.appendChild(document.createTextNode(text));
        }
    };

    Run.prototype.finish = function () {
        this.settle(null, 'done');
    };

    Run.prototype.fail = function (message, timedOut) {
        if (!this.settled && message) {
            this.append(message + '\n');
        }
        this.settle(timedOut ? 'timedout' : null, 'done');
    };

    Run.prototype.cancel = function (kind) {
        this.settle(kind, kind);
    };

    Run.prototype.settle = function (kind, state) {
        if (this.settled) {
            return;
        }
        this.settled = true;

        clearTimeout(this.timer);
        this.timer = null;

        if (this.onMessage) {
            window.removeEventListener('message', this.onMessage);
            this.onMessage = null;
        }

        if (this.frame) {
            // Removing the iframe terminates its worker and WASM instance.
            if (this.frame.parentNode) {
                this.frame.parentNode.removeChild(this.frame);
            }
            this.frame = null;
        }

        this.result.output = this.text;
        this.result.timedOut = kind === 'timedout';
        this.result.stopped = kind === 'stopped';

        this.notify(state);
        if (this.resolve) {
            this.resolve(this.result);
            this.resolve = null;
        }
    };

    // ---------------------------------------------------------------------
    // Public API
    // ---------------------------------------------------------------------

    function run(options) {
        var settings = options || {};

        if (active) {
            return Promise.reject(new Error('A run is already in progress.'));
        }
        if (LANGUAGES.indexOf(settings.language) === -1) {
            return Promise.reject(new Error('Unsupported language: ' + String(settings.language)));
        }
        if (typeof settings.code !== 'string') {
            return Promise.reject(new Error('Code must be a string.'));
        }

        active = new Run(settings);
        var current = active;

        return current.start().finally(function () {
            active = null;
        });
    }

    function stop() {
        if (active) {
            active.cancel('stopped');
        }
    }

    function isRunning() {
        return active !== null;
    }

    return {
        run: run,
        stop: stop,
        isRunning: isRunning,
    };
})();
