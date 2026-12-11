/**
 * Shared in-browser runner. Member 3 owns this file.
 *
 * Contract (see docs/team/README.md):
 *   Runner.run({ language, code, output, onState })
 *     -> Promise<{ output: string, timedOut: boolean, stopped: boolean }>
 *   Runner.stop()
 *
 * THIS IS A SKELETON: it only echoes the code back. Replace the body with the
 * sandboxed iframe + Blob Web Worker (JavaScript) / Pyodide (Python) /
 * Clang→WASM (C) / php-wasm (PHP) implementation described in
 * docs/team/03-runner-and-sandbox.md.
 */
window.Runner = (() => {
    let current = null;

    function run({ language, code, output, onState } = {}) {
        onState?.('running');

        const text = `[runner skeleton] ${language}\n\n${code}\n`;

        if (output) {
            output.textContent = text;
        }

        const result = { output: text, timedOut: false, stopped: false };
        current = Promise.resolve(result).finally(() => onState?.('done'));

        return current;
    }

    function stop() {
        // TODO: terminate the worker / recreate the Python iframe.
    }

    return { run, stop };
})();
