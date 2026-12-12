/**
 * Node harness for the JavaScript engine path of public/assets/js/sandbox.js.
 *
 * It loads the real sandbox harness in a VM with minimal browser shims,
 * captures the Blob worker source it generates, executes that source in
 * another VM, and asserts on the messages the harness posts to the parent.
 *
 * Run: node tests/js/sandbox-js.test.mjs
 */
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const sandboxSource = readFileSync(
    new URL('../../public/assets/js/sandbox.js', import.meta.url),
    'utf8'
);

const flush = () => new Promise((resolve) => setTimeout(resolve, 0));

/**
 * Boot sandbox.js with browser shims. Returns the parent-side message log and
 * a `dispatch({ language, code })` helper that simulates runner.js.
 */
function boot() {
    const messages = [];
    const blobs = new Map();
    const listeners = [];
    let worker = null;

    const parent = {
        postMessage(message) {
            messages.push(message);
        },
    };

    const window = {
        location: { origin: 'http://localhost:8080' },
        parent,
        addEventListener(type, listener) {
            if (type === 'message') {
                listeners.push(listener);
            }
        },
        crypto: globalThis.crypto,
    };

    class FakeWorker {
        constructor(url) {
            const source = blobs.get(url);
            assert.ok(source, 'worker was created from a known Blob URL');
            this.source = source;
            this.onmessage = null;
            this.onerror = null;
            worker = this;
        }

        postMessage(data) {
            this.received = data;
        }

        terminate() {
            worker = null;
        }
    }

    const document = {
        currentScript: { src: 'http://localhost:8080/assets/js/sandbox.js' },
        createElement() {
            return {};
        },
        head: { appendChild() {} },
    };

    const context = vm.createContext({
        window,
        document,
        parent,
        Blob: class {
            constructor(parts) {
                this.source = parts.join('');
            }
        },
        URL: {
            createObjectURL(blob) {
                const url = `blob:test-${blobs.size}`;
                blobs.set(url, blob.source);
                return url;
            },
            revokeObjectURL(url) {
                blobs.delete(url);
            },
        },
        Worker: FakeWorker,
        TextEncoder,
        console,
        setTimeout,
        clearTimeout,
    });

    vm.runInContext(sandboxSource, context, { filename: 'sandbox.js' });

    async function dispatch({ language, code, nonce = 'test-nonce' }) {
        for (const listener of listeners) {
            listener({ source: parent, data: { type: 'init', nonce, language, code } });
        }
        await flush();
        if (worker) {
            await runWorker(worker, messages, code);
        }
    }

    return { messages, dispatch };
}

async function runWorker(worker, messages, code) {
    const context = vm.createContext({
        console: {
            log() {},
            info() {},
            debug() {},
            trace() {},
            warn() {},
            error() {},
        },
        postMessage(message) {
            if (worker.onmessage) {
                worker.onmessage({ data: message });
            }
        },
        self: { addEventListener() {} },
    });

    vm.runInContext(worker.source, context, { filename: 'worker.js' });
    context.self.onmessage({ data: worker.received ?? { code } });
    await flush();
    await flush();
}

function output(messages) {
    return messages
        .filter((message) => message.type === 'output')
        .map((message) => message.text)
        .join('');
}

const tests = [];
const test = (name, fn) => tests.push({ name, fn });

test('console.log is captured and the run finishes', async () => {
    const { messages, dispatch } = await boot();
    await dispatch({ language: 'javascript', code: "console.log('hello', 42);" });

    assert.equal(output(messages), 'hello 42\n');
    assert.equal(messages.filter((m) => m.type === 'started').length, 1);
    assert.equal(messages.filter((m) => m.type === 'done').length, 1);
});

test('console.error goes to the same plain-text stream', async () => {
    const { messages, dispatch } = await boot();
    await dispatch({ language: 'javascript', code: "console.error('bad');" });

    assert.equal(output(messages), 'bad\n');
});

test('uncaught errors are reported and the run finishes', async () => {
    const { messages, dispatch } = await boot();
    await dispatch({ language: 'javascript', code: "throw new Error('boom');" });

    assert.match(output(messages), /boom/);
    assert.equal(messages.filter((m) => m.type === 'done').length, 1);
});

test('syntax errors report the real message, not "Script error"', async () => {
    const { messages, dispatch } = await boot();
    await dispatch({ language: 'javascript', code: 'function broken( {' });

    const text = output(messages);
    assert.match(text, /SyntaxError/);
    assert.doesNotMatch(text, /^Script error$/m);
});

test('async code is awaited', async () => {
    const { messages, dispatch } = await boot();
    await dispatch({
        language: 'javascript',
        code: "await Promise.resolve(); console.log('after await');",
    });

    assert.equal(output(messages), 'after await\n');
});

test('output is truncated at 16 KB with a single marker', async () => {
    const { messages, dispatch } = await boot();
    await dispatch({ language: 'javascript', code: "console.log('x'.repeat(20000));" });

    const text = output(messages);
    const marker = '\n... [output truncated at 16 KB]';
    assert.equal(text.split(marker).length - 1, 1, 'marker appears exactly once');
    assert.ok(text.length <= 16 * 1024 + marker.length);
    assert.ok(text.startsWith('x'.repeat(100)));
});

test('the cap is measured in UTF-8 bytes, not characters', async () => {
    const { messages, dispatch } = await boot();
    await dispatch({ language: 'javascript', code: "console.log('€'.repeat(6000));" });

    const text = output(messages);
    const marker = '\n... [output truncated at 16 KB]';
    assert.equal(text.split(marker).length - 1, 1);
    assert.ok(new TextEncoder().encode(text).length <= 16 * 1024 + marker.length);
});

test('messages carry the run nonce', async () => {
    const { messages, dispatch } = await boot();
    await dispatch({ language: 'javascript', code: "console.log('x');", nonce: 'abc123' });

    assert.ok(messages.length > 0);
    assert.ok(messages.every((message) => message.nonce === 'abc123'));
});

test('a second init message is ignored', async () => {
    const { messages, dispatch } = await boot();
    await dispatch({ language: 'javascript', code: "console.log('one');" });
    const count = messages.length;
    await dispatch({ language: 'javascript', code: "console.log('two');" });

    assert.equal(messages.length, count);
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
