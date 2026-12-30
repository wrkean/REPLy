<?php

/**
 * Visual create-post section.
 *
 * Posting is not connected yet: this is intentionally not a <form> and has
 * no POST action. Backend integration will replace it with the create flow.
 *
 * @var array{username: string, avatar_url: ?string}|null $viewer
 * @var callable(string): string $initialsOf
 * @var callable(string): int $avatarVariantOf
 */
?>
<section class="card feed-composer" id="composer" aria-labelledby="composer-title">
    <div class="card-body">
        <?php if ($viewer !== null): ?>
            <?php
            $viewerUsername = (string) $viewer['username'];
            $viewerAvatarUrl = $viewer['avatar_url'] ?? null;
            ?>
            <h2 class="visually-hidden" id="composer-title">Create a post</h2>
            <div class="d-flex align-items-start gap-3">
                <?php if (is_string($viewerAvatarUrl) && $viewerAvatarUrl !== ''): ?>
                    <img class="feed-avatar feed-avatar--img" src="<?= e($viewerAvatarUrl) ?>" alt="" width="44" height="44">
                <?php else: ?>
                    <span class="feed-avatar feed-avatar--v<?= $avatarVariantOf($viewerUsername) ?>" aria-hidden="true"><?= e($initialsOf($viewerUsername)) ?></span>
                <?php endif; ?>

                <div class="flex-grow-1 feed-min-0">
                    <label class="visually-hidden" for="composer-prompt">Share a post</label>
                    <textarea class="form-control feed-composer-prompt" id="composer-prompt" rows="2"
                              placeholder="Share a code snippet or a project..."></textarea>

                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-sm btn-outline-dark feed-composer-toggle" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#composer-code"
                                    aria-expanded="false" aria-controls="composer-code">
                                Code snippet
                            </button>
                            <button class="btn btn-sm btn-outline-dark feed-composer-toggle" type="button"
                                    data-bs-toggle="collapse" data-bs-target="#composer-project"
                                    aria-expanded="false" aria-controls="composer-project">
                                Project
                            </button>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="small text-secondary" id="composer-preview-hint">Posting not connected yet</span>
                            <button class="btn btn-sm btn-dark feed-composer-submit" type="button" disabled
                                    aria-describedby="composer-preview-hint">Post</button>
                        </div>
                    </div>

                    <div class="collapse feed-composer-panel" id="composer-code">
                        <div class="mb-3">
                            <label class="form-label" for="composer-language">Language</label>
                            <select class="form-select" id="composer-language">
                                <option value="javascript">JavaScript</option>
                                <option value="python">Python</option>
                                <option value="c">C</option>
                                <option value="php">PHP</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="composer-code-input">Code</label>
                            <textarea class="form-control feed-code-input" id="composer-code-input" rows="6"
                                      spellcheck="false" placeholder="console.log('Hello, REPLy!');"></textarea>
                            <div class="form-text">Max 20 KB. Snippets run in the browser only when someone clicks Run.</div>
                        </div>
                    </div>

                    <div class="collapse feed-composer-panel" id="composer-project">
                        <div class="mb-3">
                            <label class="form-label" for="composer-project-title">Title</label>
                            <input class="form-control" id="composer-project-title" type="text"
                                   placeholder="What are you building?" maxlength="120">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="composer-project-description">Description</label>
                            <textarea class="form-control" id="composer-project-description" rows="4"
                                      placeholder="Tell people what the project does and what you would like feedback on."></textarea>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label class="form-label" for="composer-project-tags">Tags</label>
                                <input class="form-control" id="composer-project-tags" type="text"
                                       placeholder="php, postgres, bootstrap">
                            </div>
                            <div class="col-md-7">
                                <label class="form-label" for="composer-project-link">Project link</label>
                                <input class="form-control" id="composer-project-link" type="url"
                                       placeholder="https://example.com/project">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="feed-composer-cta">
                <div class="d-flex align-items-center gap-3">
                    <span class="feed-avatar feed-avatar--v0" aria-hidden="true">R</span>
                    <div>
                        <h2 class="h6 fw-bold mb-1" id="composer-title">Join the conversation</h2>
                        <p class="small text-secondary mb-0">
                            Log in to share a runnable snippet, post a project, and join the discussion.
                        </p>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-sm btn-dark" href="/login?next=%2F">Log in</a>
                    <a class="btn btn-sm btn-outline-dark" href="/register">Register</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
