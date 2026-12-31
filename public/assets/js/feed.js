/**
 * REPLy feed interactions (Member 2).
 *
 * - Switches the composer between text, code-snippet, and project modes.
 * - Points the delete confirmation modal at the chosen own post.
 * - Wires feed Run/Stop controls to the shared in-browser Runner.
 *
 * Code execution stays entirely client-side in the existing sandbox; this
 * file never renders output with innerHTML.
 */
(function () {
    'use strict';

    var MAX_CODE_BYTES = 20 * 1024;
    var encoder = new TextEncoder();

    function byteLength(text) {
        return encoder.encode(String(text)).length;
    }

    // Composer: text, code snippet, and project fields, plus code byte counter.

    document.querySelectorAll('[data-composer-form]').forEach(function (form) {
        var body = form.querySelector('[data-composer-body]');
        var bodyWrap = form.querySelector('[data-composer-body-wrap]');
        var codePanel = form.querySelector('[data-composer-panel="code"]');
        var codeInput = form.querySelector('[data-composer-code]');
        var codeSize = form.querySelector('[data-code-size]');
        var projectPanel = form.querySelector('[data-composer-panel="project"]');
        var titleInput = form.querySelector('[data-composer-title]');
        var linkInput = form.querySelector('[data-composer-link]');
        var radios = form.querySelectorAll('input[name="post_type"]');

        function currentType() {
            var checked = form.querySelector('input[name="post_type"]:checked');
            return checked ? checked.value : 'text';
        }

        function updateSize() {
            if (!codeInput || !codeSize) {
                return;
            }
            var bytes = byteLength(codeInput.value);
            codeSize.textContent = bytes + ' B / 20 KB';
            codeSize.classList.toggle('text-danger', bytes > MAX_CODE_BYTES);
        }

        function updateMode() {
            var type = currentType();
            var codeMode = type === 'code';
            var projectMode = type === 'project';

            if (codePanel) {
                codePanel.hidden = !codeMode;
            }
            if (projectPanel) {
                projectPanel.hidden = !projectMode;
            }
            if (bodyWrap) {
                bodyWrap.hidden = projectMode;
            }
            if (body) {
                body.required = type === 'text';
                body.placeholder = codeMode
                    ? 'Explain what your code does (optional)...'
                    : 'Ask a programming question, share a tip, or start a discussion...';
            }
            if (codeInput) {
                codeInput.required = codeMode;
            }
            if (titleInput) {
                titleInput.required = projectMode;
            }
            if (linkInput) {
                linkInput.required = projectMode;
            }
            updateSize();
        }

        radios.forEach(function (radio) {
            radio.addEventListener('change', updateMode);
        });
        if (codeInput) {
            codeInput.addEventListener('input', updateSize);
        }

        updateMode();
    });

    // Delete confirmation modal: target the own post that opened it.

    document.querySelectorAll('[data-delete-post-action]').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            var modal = document.getElementById('deletePostModal');
            if (!modal) {
                return;
            }
            var form = modal.querySelector('[data-delete-form]');
            if (form) {
                form.setAttribute('action', trigger.getAttribute('data-delete-post-action') || '');
            }
            var label = modal.querySelector('[data-delete-post-label]');
            if (label) {
                var text = trigger.getAttribute('data-delete-post-label') || '';
                label.textContent = text ? 'Post: ' + text : '';
                label.hidden = text === '';
            }
        });
    });

    // Open a post's comments when a link or redirect targets its hash.

    function openHashPanel() {
        if (!window.location.hash || window.location.hash.length < 2) {
            return;
        }

        var id;
        try {
            id = decodeURIComponent(window.location.hash.slice(1));
        } catch (error) {
            return;
        }

        var target = document.getElementById(id);
        if (target && target.tagName === 'DETAILS') {
            target.open = true;
        }
    }

    openHashPanel();
    window.addEventListener('hashchange', openHashPanel);

    // Feed code cards: wire Run/Stop to the shared Runner.

    var blocks = Array.prototype.slice.call(document.querySelectorAll('[data-run-code]'));
    if (blocks.length === 0) {
        return;
    }

    var runner = window.Runner;

    function setBusy(busy, activeBlock) {
        blocks.forEach(function (block) {
            var runButton = block.querySelector('[data-run-btn]');
            var stopButton = block.querySelector('[data-run-stop]');
            if (runButton) {
                runButton.disabled = busy;
            }
            if (stopButton) {
                stopButton.hidden = !busy || block !== activeBlock;
            }
        });
    }

    if (!runner) {
        setBusy(false, null);
        blocks.forEach(function (block) {
            var runButton = block.querySelector('[data-run-btn]');
            if (runButton) {
                runButton.disabled = true;
                runButton.title = 'Runner is unavailable.';
            }
        });
        return;
    }

    blocks.forEach(function (block) {
        var runButton = block.querySelector('[data-run-btn]');
        var stopButton = block.querySelector('[data-run-stop]');
        var panel = block.parentNode ? block.parentNode.querySelector('[data-run-panel]') : null;
        var output = panel ? panel.querySelector('[data-run-output]') : null;
        var state = panel ? panel.querySelector('[data-run-state]') : null;

        if (!runButton || !panel || !output) {
            return;
        }

        var language = block.getAttribute('data-language') || '';
        var code = block.getAttribute('data-code') || '';

        function setState(label) {
            if (state) {
                state.textContent = label;
            }
        }

        runButton.addEventListener('click', async function () {
            if (runner.isRunning()) {
                return;
            }

            panel.hidden = false;
            output.textContent = '';
            setState('');

            if (byteLength(code) > MAX_CODE_BYTES) {
                setState('Error');
                output.textContent = 'Snippet is larger than 20 KB.';
                return;
            }

            setBusy(true, block);

            try {
                await runner.run({
                    language: language,
                    code: code,
                    output: output,
                    onState: function (next) {
                        if (next === 'loading') {
                            setState('Loading engine...');
                        } else if (next === 'running') {
                            setState('Running...');
                        } else if (next === 'timedout') {
                            setState('Timed out after 5 s');
                            output.appendChild(document.createTextNode('\n[stopped after 5 s]\n'));
                        } else if (next === 'stopped') {
                            setState('Stopped');
                            output.appendChild(document.createTextNode('\n[stopped]\n'));
                        } else if (next === 'done') {
                            setState('Done');
                        }
                    },
                });
            } catch (error) {
                output.textContent = String(error && error.message ? error.message : error);
                setState('Error');
            } finally {
                setBusy(false, null);
            }
        });

        if (stopButton) {
            stopButton.addEventListener('click', function () {
                runner.stop();
            });
        }
    });
})();
