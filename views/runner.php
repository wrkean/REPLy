<?php
$loggedIn = \Reply\Auth::user() !== null;
$localBypass = !$loggedIn && env('APP_ENV') === 'local';
$canRun = $loggedIn || $localBypass;
?>
<link rel="stylesheet" href="/assets/vendor/codemirror/lib/codemirror.css">
<link rel="stylesheet" href="/assets/vendor/codemirror/theme/material-darker.css">
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h1 class="h4 mb-0">Runner</h1>
                    <span class="badge text-bg-secondary" id="state" aria-live="polite">idle</span>
                </div>
                <div class="mb-2">
                    <label class="form-label" for="language">Language</label>
                    <select class="form-select" id="language">
                        <option value="javascript">JavaScript</option>
                        <option value="python">Python</option>
                        <option value="c">C</option>
                        <option value="php">PHP</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label" for="code">Code</label>
                    <textarea class="form-control font-monospace" id="code" rows="10" spellcheck="false">console.log('hello from REPLy');</textarea>
                    <div class="form-text d-flex justify-content-between">
                        <span id="size">0 B</span>
                        <span>Max 20 KB &middot; Ctrl+Enter to run</span>
                    </div>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <?php if ($canRun): ?>
                        <button class="btn btn-dark" id="run" type="button">Run</button>
                        <button class="btn btn-outline-danger" id="stop" type="button" disabled>Stop</button>
                        <?php if ($localBypass): ?>
                            <span class="badge text-bg-warning" title="Login is bypassed because APP_ENV=local">
                                local: login bypassed
                            </span>
                        <?php endif; ?>
                    <?php else: ?>
                        <a class="btn btn-dark" href="/login">Log in to run code</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 text-secondary mb-0">Output</h2>
                    <button class="btn btn-sm btn-link text-secondary d-none" id="clear" type="button">Clear</button>
                </div>
                <pre class="mb-0 font-monospace small flex-grow-1" id="output"
                     style="white-space: pre-wrap; word-break: break-word; min-height: 8rem;"></pre>
            </div>
        </div>
    </div>
</div>

<script src="/assets/vendor/codemirror/lib/codemirror.js"></script>
<script src="/assets/vendor/codemirror/mode/xml/xml.js"></script>
<script src="/assets/vendor/codemirror/mode/javascript/javascript.js"></script>
<script src="/assets/vendor/codemirror/mode/css/css.js"></script>
<script src="/assets/vendor/codemirror/mode/htmlmixed/htmlmixed.js"></script>
<script src="/assets/vendor/codemirror/mode/clike/clike.js"></script>
<script src="/assets/vendor/codemirror/mode/php/php.js"></script>
<script src="/assets/vendor/codemirror/mode/python/python.js"></script>
<script src="/assets/vendor/codemirror/addon/edit/matchbrackets.js"></script>
<script src="/assets/vendor/codemirror/addon/edit/closebrackets.js"></script>
<script src="/assets/js/runner.js"></script>
<script>
    (() => {
        const MAX_SNIPPET_BYTES = 20 * 1024;
        const MODES = {
            javascript: 'javascript',
            python: 'python',
            php: 'php',
            c: 'text/x-csrc',
        };
        const SAMPLES = {
            javascript: "console.log('hello from REPLy');\nconsole.log([1, 2, 3].map((n) => n * 2));",
            python: "print('hello from REPLy')\nprint(sum(range(10)))",
            c: "#include <stdio.h>\n\nint main(void) {\n    printf(\"hello from REPLy\\n\");\n    return 0;\n}",
            php: "<" + "?php\necho 'hello from REPLy' . PHP_EOL;\necho implode(',', range(1, 5)) . PHP_EOL;",
        };

        const output = document.getElementById('output');
        const textarea = document.getElementById('code');
        const size = document.getElementById('size');
        const language = document.getElementById('language');
        const state = document.getElementById('state');
        const runButton = document.getElementById('run');
        const stopButton = document.getElementById('stop');
        const clearButton = document.getElementById('clear');

        const editor = CodeMirror.fromTextArea(textarea, {
            mode: MODES.javascript,
            theme: 'material-darker',
            lineNumbers: true,
            matchBrackets: true,
            autoCloseBrackets: true,
            indentUnit: 4,
            tabSize: 4,
            extraKeys: {
                'Ctrl-Enter': () => runButton?.click(),
                'Cmd-Enter': () => runButton?.click(),
            },
        });
        editor.setSize(null, 340);

        const byteLength = (text) => new TextEncoder().encode(text).length;

        const updateSize = () => {
            const bytes = byteLength(editor.getValue());
            size.textContent = `${bytes} B`;
            size.classList.toggle('text-danger', bytes > MAX_SNIPPET_BYTES);
        };

        const setState = (label, variant) => {
            state.textContent = label;
            state.className = `badge text-bg-${variant}`;
        };

        const setIdle = () => {
            if (runButton) runButton.disabled = false;
            if (stopButton) stopButton.disabled = true;
            setState('idle', 'secondary');
        };

        const showError = (message) => {
            setState('error', 'danger');
            output.appendChild(document.createTextNode(message + '\n'));
        };

        language.addEventListener('change', () => {
            editor.setOption('mode', MODES[language.value] ?? MODES.javascript);
            editor.setValue(SAMPLES[language.value] ?? '');
            editor.focus();
            updateSize();
        });

        editor.on('change', updateSize);

        clearButton?.addEventListener('click', () => {
            output.textContent = '';
        });

        runButton?.addEventListener('click', async () => {
            if (Runner.isRunning()) return;

            const source = editor.getValue();

            if (byteLength(source) > MAX_SNIPPET_BYTES) {
                showError('Snippet is larger than 20 KB.');
                return;
            }

            output.textContent = '';
            clearButton.classList.remove('d-none');
            runButton.disabled = true;
            stopButton.disabled = false;
            setState('running', 'warning');

            try {
                const result = await Runner.run({
                    language: language.value,
                    code: source,
                    output,
                    onState: (next) => {
                        if (next === 'loading') {
                            setState('loading engine', 'info');
                        } else if (next === 'running') {
                            setState('running', 'warning');
                        } else if (next === 'timedout') {
                            setState('timed out', 'danger');
                            output.appendChild(document.createTextNode('\n[stopped after 5 s]\n'));
                        } else if (next === 'stopped') {
                            setState('stopped', 'secondary');
                            output.appendChild(document.createTextNode('\n[stopped]\n'));
                        } else {
                            setIdle();
                        }
                    },
                });

                if (result.timedOut || result.stopped) {
                    return;
                }
                setState('done', 'success');
            } catch (error) {
                showError(String(error && error.message ? error.message : error));
            } finally {
                runButton.disabled = false;
                stopButton.disabled = true;
            }
        });

        stopButton?.addEventListener('click', () => {
            Runner.stop();
        });

        updateSize();
    })();
</script>
