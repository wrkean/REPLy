<?php

/**
 * @var array<string, int> $popularTags Tag name => number of project posts using it.
 * @var string $activeTag Currently selected tag, or an empty string.
 */
?>
<aside class="col-xl-3 d-none d-xl-block feed-sidebar-right" aria-label="Feed information">
    <div class="feed-sidebar-sticky">
        <section class="feed-side-card" aria-labelledby="feed-about-title">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="feed-brand-mark" aria-hidden="true">R</span>
                <h2 class="h6 fw-bold mb-0" id="feed-about-title">About REPLy</h2>
            </div>
            <p class="small text-secondary mb-3">
                A community for developers who share questions, runnable snippets, and the projects they are building.
            </p>
            <ul class="feed-facts">
                <li class="feed-fact">
                    <span><strong>On click</strong>Code runs only when you press Run.</span>
                </li>
                <li class="feed-fact">
                    <span><strong>In your browser</strong>Sandboxed, with no server-side execution.</span>
                </li>
                <li class="feed-fact">
                    <span><strong>5 s &middot; 16 KB</strong>Time limit and output cap per run.</span>
                </li>
            </ul>
        </section>

        <section class="feed-side-card" aria-labelledby="feed-tags-title">
            <h2 class="feed-side-title" id="feed-tags-title">Popular tags</h2>
            <?php if ($popularTags !== []): ?>
                <div class="feed-tags">
                    <?php foreach ($popularTags as $tag => $count): ?>
                        <a class="feed-tag<?= $activeTag === $tag ? ' is-active' : '' ?>"
                           href="/?tag=<?= e(rawurlencode($tag)) ?>"<?= $activeTag === $tag ? ' aria-current="page"' : '' ?>>
                            #<?= e($tag) ?>
                            <span class="feed-tag-count"><?= (int) $count ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="small text-secondary mb-0">Tags will appear as projects are shared.</p>
            <?php endif; ?>
            <p class="small text-secondary mt-3 mb-0">Tags are attached to project posts.</p>
        </section>

        <section class="feed-side-card" aria-labelledby="feed-how-title">
            <h2 class="feed-side-title" id="feed-how-title">How it works</h2>
            <ol class="feed-steps">
                <li class="feed-step">Share a question, a runnable snippet, or the project you are building.</li>
                <li class="feed-step">Press Run to try a snippet in your browser.</li>
                <li class="feed-step">React, comment, and follow developers you want to keep up with.</li>
            </ol>
        </section>
    </div>
</aside>
