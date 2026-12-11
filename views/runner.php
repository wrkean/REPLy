<div class="row">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body">
                <h1 class="h4 mb-3">Runner</h1>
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
                    <textarea class="form-control font-monospace" id="code" rows="8" spellcheck="false">console.log('hello from REPLy');</textarea>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-dark" id="run" type="button">Run</button>
                    <button class="btn btn-outline-danger" id="stop" type="button" disabled>Stop</button>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 text-secondary">Output</h2>
                <pre class="mb-0 font-monospace small" id="output" style="white-space: pre-wrap; min-height: 8rem;"></pre>
            </div>
        </div>
    </div>
</div>

<script src="/assets/js/runner.js"></script>
<script>
    const output = document.getElementById('output');
    const runButton = document.getElementById('run');
    const stopButton = document.getElementById('stop');

    runButton.addEventListener('click', async () => {
        output.textContent = '';
        runButton.disabled = true;
        stopButton.disabled = false;

        try {
            await Runner.run({
                language: document.getElementById('language').value,
                code: document.getElementById('code').value,
                output,
                onState: (state) => {
                    if (state === 'running') {
                        return;
                    }
                    runButton.disabled = false;
                    stopButton.disabled = true;
                },
            });
        } catch (error) {
            output.textContent = String(error);
            runButton.disabled = false;
            stopButton.disabled = true;
        }
    });

    stopButton.addEventListener('click', () => {
        Runner.stop();
    });
</script>
