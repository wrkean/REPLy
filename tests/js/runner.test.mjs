/**
 * Node harness for public/assets/js/runner.js (the parent side).
 *
 * Shims a minimal DOM (iframe, text nodes, message events, timers) so the
 * sandbox lifecycle can be tested without a browser: nonce validation,
 * output capping, the 5 s timeout, Stop, and engine-load timeout.
 *
 * Run: node tests/js/runner.test.mjs
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const runnerSource = readFileSync(
    new URL('../../public/assets/js/runner.js', import.meta.url),
    'utf8'
);

function boot() {
    const messageListeners = [];
    const timers = new Map();
    let nextTimer = 1;
    let now = 0;
    let lastFrame = null;
    let text = '';

    const window = {
        location: { origin: 'http://localhost:8080' },
        crypto: {
            getRandomValues(bytes) {
                for (let index = 0; index < bytes.length; index += 1) {
                    bytes[index] = index;
                }
                return bytes;
            },
        },
        addEventListener(type, listener) {
            if (type === 'message') {
                messageListeners.push(listener);
            }
        },
        removeEventListener(type, listener) {
            const index = messageListeners.indexOf(listener);
            if (index !== -1) {
                messageListeners.splice(index, 1);
            }
        },
    };

    const body = {
        appendChild(frame) {
            frame.parentNode = body;
        },
        removeChild(frame) {
            frame.parentNode = null;
        },
    };

    const document = {
        createElement(tag) {
            if (tag === 'iframe') {
                const frame = {
                    tagName: 'IFRAME',
                    style: {},
                    attrs: {},
                    srcdoc: '',
                    sent: [],
                    listeners: {},
                    parentNode: null,
                    contentWindow: {
                        postMessage(message) {
                            frame.sent.push(message);
                        },
                    },
                    setAttribute(name, value) {
                        this.attrs[name] = value;
                    },
                    addEventListener(type, listener) {
                        this.listeners[type] = listener;
                    },
                    load() {
                        this.listeners.load?.();
                    },
                    emit(data) {
                        dispatch(this.contentWindow, data);
                    },
                };
                lastFrame = frame;
                return frame;
            }
            throw new Error(`unexpected element: ${tag}`);
        },
        createTextNode(value) {
            return { text: value };
        },
        body,
    };

    function setTimeoutShim(fn, delay) {
        const id = nextTimer++;
        timers.set(id, { fn, at: now + delay });
        return id;
    }

    function clearTimeoutShim(id) {
        timers.delete(id);
    }

    function advance(ms) {
        now += ms;
        for (const [id, timer] of [...timers].sort((a, b) => a[1].at - b[1].at)) {
            if (timer.at <= now) {
                timers.delete(id);
                timer.fn();
            }
        }
    }

    function dispatch(source, data) {
        for (const listener of messageListeners.slice()) {
            listener({ source, data });
        }
    }

    const context = vm.createContext({
        window,
        document,
        TextEncoder,
        setTimeout: setTimeoutShim,
        clearTimeout: clearTimeoutShim,
    });

    vm.runInContext(runnerSource, context, { filename: 'runner.js' });

    const outputElement = {
        appendChild(node) {
            text += node.text;
        },
    };

    async function startRun(options = {}) {
        const states = [];
        const promise = window.Runner.run({
            language: 'javascript',
            code: "console.log('x')",
            output: outputElement,
            onState: (state) => states.push(state),
            ...options,
        });
        const frame = lastFrame;
        frame.load();
        const init = frame.sent[0];
        return { promise, frame, states, nonce: init.nonce };
    }

    return { window, advance, dispatch, startRun, output: () => text, timers };
}

const tests = [];
const test = (name, fn) => tests.push({ name, fn });

test('a run resolves with the collected output', async () => {
    const { startRun } = boot();
    const { promise, frame, nonce, states } = await startRun();

    frame.emit({ nonce, type: 'started' });
    frame.emit({ nonce, type: 'output', text: 'hi\n' });
    frame.emit({ nonce, type: 'done' });

    const result = await promise;
    assert.equal(result.output, 'hi\n');
    assert.equal(result.timedOut, false);
    assert.equal(result.stopped, false);
    assert.deepEqual(states, ['running', 'done']);
    assert.equal(frame.parentNode, null, 'iframe is removed');
    assert.match(frame.srcdoc, /wasm-unsafe-eval/, 'CSP allows WebAssembly');
    assert.match(frame.srcdoc, /'unsafe-eval'/, 'CSP allows eval for syntax-error reporting');
    assert.equal(frame.attrs.sandbox, 'allow-scripts');
});

test('the sandbox document never contains user code', async () => {
    const { startRun } = boot();
    const { frame } = await startRun({
        code: "console.log('</script><img src=x onerror=alert(1)>')",
    });

    assert.ok(!frame.srcdoc.includes('<img'), 'user code is not interpolated into srcdoc');
    assert.equal(frame.sent[0].code, "console.log('</script><img src=x onerror=alert(1)>')");
});

test('the loading state is forwarded while an engine loads', async () => {
    const { startRun } = boot();
    const { promise, frame, nonce, states } = await startRun({ language: 'python' });

    frame.emit({ nonce, type: 'loading' });
    frame.emit({ nonce, type: 'started' });
    frame.emit({ nonce, type: 'done' });

    await promise;
    assert.deepEqual(states, ['running', 'loading', 'done']);
});

test('the 5 s timeout fires after started and marks timedOut', async () => {
    const { advance, startRun } = boot();
    const { promise, frame, nonce, states } = await startRun();

    frame.emit({ nonce, type: 'started' });
    advance(4999);
    assert.deepEqual(states, ['running']);
    advance(1);

    const result = await promise;
    assert.equal(result.timedOut, true);
    assert.equal(result.stopped, false);
    assert.deepEqual(states, ['running', 'timedout']);
    assert.equal(frame.parentNode, null);
});

test('the timeout does not start until user code starts', async () => {
    const { advance, startRun } = boot();
    const { promise, frame, nonce } = await startRun();

    advance(60000);
    assert.equal(frame.parentNode !== null, true, 'still waiting for the engine');

    frame.emit({ nonce, type: 'started' });
    advance(5000);
    assert.equal((await promise).timedOut, true);
});

test('Stop resolves the run as stopped', async () => {
    const { startRun, window } = boot();
    const { promise, frame, nonce, states } = await startRun();

    frame.emit({ nonce, type: 'started' });
    window.Runner.stop();

    const result = await promise;
    assert.equal(result.stopped, true);
    assert.equal(result.timedOut, false);
    assert.deepEqual(states, ['running', 'stopped']);
    assert.equal(frame.parentNode, null);
});

test('messages with the wrong nonce are ignored', async () => {
    const { startRun } = boot();
    const { promise, frame, nonce } = await startRun();

    frame.emit({ nonce: 'wrong', type: 'started' });
    frame.emit({ nonce: 'wrong', type: 'output', text: 'evil\n' });
    frame.emit({ nonce, type: 'started' });
    frame.emit({ nonce, type: 'done' });

    const result = await promise;
    assert.equal(result.output, '');
});

test('messages from another source are ignored', async () => {
    const { dispatch, startRun } = boot();
    const { promise, frame, nonce } = await startRun();

    dispatch({ not: 'the iframe' }, { nonce, type: 'started' });
    dispatch({ not: 'the iframe' }, { nonce, type: 'output', text: 'evil\n' });
    frame.emit({ nonce, type: 'started' });
    frame.emit({ nonce, type: 'done' });

    const result = await promise;
    assert.equal(result.output, '');
});

test('parent output cap truncates with a single marker', async () => {
    const { startRun } = boot();
    const { promise, frame, nonce } = await startRun();

    frame.emit({ nonce, type: 'started' });
    frame.emit({ nonce, type: 'output', text: 'x'.repeat(20000) });
    frame.emit({ nonce, type: 'done' });

    const result = await promise;
    const marker = '\n... [output truncated at 16 KB]';
    assert.equal(result.output.split(marker).length - 1, 1);
    assert.ok(result.output.length <= 16 * 1024 + marker.length);
});

test('engine load timeout reports an error instead of hanging', async () => {
    const { advance, startRun } = boot();
    const { promise, states } = await startRun();

    advance(120000);
    const result = await promise;
    assert.equal(result.timedOut, false);
    assert.match(result.output, /did not finish loading/);
    assert.deepEqual(states, ['running', 'done']);
});

test('a second run is rejected while one is active', async () => {
    const { startRun, window } = boot();
    const { promise, frame, nonce } = await startRun();

    await assert.rejects(
        window.Runner.run({ language: 'javascript', code: '', output: null }),
        /already in progress/
    );

    frame.emit({ nonce, type: 'started' });
    frame.emit({ nonce, type: 'done' });
    await promise;
    assert.equal(window.Runner.isRunning(), false);
});

let failed = 0;
for (const { name, fn } of tests) {
    try {
        await fn();
        console.log(`ok - ${name}`);
    } catch (error) {
        failed += 1;
        console.error(`not ok - ${name}`);
        console.error(error);
    }
}

if (failed > 0) {
    console.error(`${failed} of ${tests.length} tests failed`);
    process.exit(1);
}
console.log(`${tests.length} tests passed`);
