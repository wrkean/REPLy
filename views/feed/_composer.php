<?php

/**
 * Create-post form for logged-in users (text posts, code snippets, projects).
 *
 * @var array{username: string, avatar_url: ?string}|null $viewer
 * @var array{post_type: string, body: string, language: string, code: string, title: string, description: string, tags: string, link: string, errors: array<string, string>} $composer
 * @var callable(string): string $initialsOf
 * @var callable(string): int $avatarVariantOf
 */
use Reply\Post;

$rawPostType = (string) ($composer['post_type'] ?? 'text');
$postType = in_array($rawPostType, ['text', 'code', 'project'], true) ? $rawPostType : 'text';
$bodyValue = (string) ($composer['body'] ?? '');
$codeValue = (string) ($composer['code'] ?? '');
$languageValue = (string) ($composer['language'] ?? 'javascript');
$titleValue = (string) ($composer['title'] ?? '');
$descriptionValue = (string) ($composer['description'] ?? '');
$tagsValue = (string) ($composer['tags'] ?? '');
$linkValue = (string) ($composer['link'] ?? '');
$languages = [
    'javascript' => 'JavaScript',
    'python' => 'Python',
    'c' => 'C',
    'php' => 'PHP',
];
if (!isset($languages[$languageValue])) {
    $languageValue = 'javascript';
}
$errors = is_array($composer['errors'] ?? null) ? $composer['errors'] : [];
$formError = (string) ($errors['form'] ?? '');
$typeError = (string) ($errors['post_type'] ?? '');
$bodyError = (string) ($errors['body'] ?? '');
$codeError = (string) ($errors['code'] ?? '');
$languageError = (string) ($errors['language'] ?? '');
$titleError = (string) ($errors['title'] ?? '');
$descriptionError = (string) ($errors['description'] ?? '');
$tagsError = (string) ($errors['tags'] ?? '');
$linkError = (string) ($errors['link'] ?? '');
$bodyPlaceholder = $postType === 'code'
    ? 'Explain what your code does (optional)...'
    : 'Ask a programming question, share a tip, or start a discussion...';
?>
<section class="card feed-composer<?= $viewer === null ? ' feed-composer--guest' : '' ?><?= $postType === 'project' ? ' feed-composer--project' : '' ?>" id="composer" aria-labelledby="composer-title">
    <div class="card-body">
        <?php if ($viewer !== null): ?>
            <?php
            $viewerUsername = (string) $viewer['username'];
            $viewerAvatarUrl = $viewer['avatar_url'] ?? null;
            ?>
            <h2 class="visually-hidden" id="composer-title">Create a post</h2>
            <form method="post" action="/posts" class="feed-composer-form" data-composer-form>
                <?= csrf_field() ?>
                <div class="d-flex align-items-start gap-3">
                    <?php if (is_string($viewerAvatarUrl) && $viewerAvatarUrl !== ''): ?>
                        <img class="feed-avatar feed-avatar--img" src="<?= e($viewerAvatarUrl) ?>" alt="" width="44" height="44">
                    <?php else: ?>
                        <span class="feed-avatar feed-avatar--v<?= $avatarVariantOf($viewerUsername) ?>" aria-hidden="true"><?= e($initialsOf($viewerUsername)) ?></span>
                    <?php endif; ?>

                    <div class="flex-grow-1 feed-min-0">
                        <?php if ($formError !== ''): ?>
                            <div class="alert alert-danger py-2 small mb-3" role="alert"><?= e($formError) ?></div>
                        <?php endif; ?>

                        <div class="btn-group btn-group-sm feed-composer-modes" role="group" aria-label="Post type">
                            <input class="btn-check" type="radio" name="post_type" id="composer-type-text"
                                   value="text" autocomplete="off"<?= $postType === 'text' ? ' checked' : '' ?>>
                            <label class="btn btn-outline-dark" for="composer-type-text">Text</label>
                            <input class="btn-check" type="radio" name="post_type" id="composer-type-code"
                                   value="code" autocomplete="off"<?= $postType === 'code' ? ' checked' : '' ?>>
                            <label class="btn btn-outline-dark" for="composer-type-code">Code snippet</label>
                            <input class="btn-check" type="radio" name="post_type" id="composer-type-project"
                                   value="project" autocomplete="off"<?= $postType === 'project' ? ' checked' : '' ?>>
                            <label class="btn btn-outline-dark" for="composer-type-project">Project</label>
                        </div>
                        <?php if ($typeError !== ''): ?>
                            <div class="invalid-feedback d-block"><?= e($typeError) ?></div>
                        <?php endif; ?>

                        <div data-composer-body-wrap<?= $postType === 'project' ? ' hidden' : '' ?>>
                            <label class="visually-hidden" for="composer-body">Post text</label>
                            <textarea class="form-control feed-composer-prompt mt-2<?= $bodyError !== '' ? ' is-invalid' : '' ?>"
                                      id="composer-body" name="body" rows="3" maxlength="<?= Post::MAX_BODY_CHARS ?>"
                                      placeholder="<?= e($bodyPlaceholder) ?>"
                                      data-composer-body
                                      <?= $bodyError !== '' ? ' aria-invalid="true" aria-describedby="composer-body-error"' : '' ?>
                                      <?= $postType === 'text' ? ' required' : '' ?>><?= e($bodyValue) ?></textarea>
                            <?php if ($bodyError !== ''): ?>
                                <div class="invalid-feedback d-block" id="composer-body-error"><?= e($bodyError) ?></div>
                            <?php else: ?>
                                <div class="form-text">Max <?= number_format(Post::MAX_BODY_CHARS) ?> characters.</div>
                            <?php endif; ?>
                        </div>

                        <div class="feed-composer-panel" id="composer-code-panel" data-composer-panel="code"<?= $postType === 'code' ? '' : ' hidden' ?>>
                            <div class="mb-3">
                                <label class="form-label" for="composer-language">Language</label>
                                <select class="form-select<?= $languageError !== '' ? ' is-invalid' : '' ?>"
                                        id="composer-language" name="language"
                                        <?= $languageError !== '' ? ' aria-invalid="true" aria-describedby="composer-language-error"' : '' ?>>
                                    <?php foreach ($languages as $value => $label): ?>
                                        <option value="<?= e($value) ?>"<?= $languageValue === $value ? ' selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if ($languageError !== ''): ?>
                                    <div class="invalid-feedback" id="composer-language-error"><?= e($languageError) ?></div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="feed-composer-label-row">
                                    <label class="form-label mb-0" for="composer-code-input">Code</label>
                                    <span class="feed-composer-size" data-code-size aria-live="polite">0 B / 20 KB</span>
                                </div>
                                <textarea class="form-control feed-code-input<?= $codeError !== '' ? ' is-invalid' : '' ?>"
                                          id="composer-code-input" name="code" rows="6" spellcheck="false"
                                          placeholder="console.log('Hello, REPLy!');"
                                          data-composer-code
                                          <?= $codeError !== '' ? ' aria-invalid="true" aria-describedby="composer-code-error"' : ' aria-describedby="composer-code-hint"' ?>
                                          <?= $postType === 'code' ? ' required' : '' ?>><?= e($codeValue) ?></textarea>
                                <?php if ($codeError !== ''): ?>
                                    <div class="invalid-feedback d-block" id="composer-code-error"><?= e($codeError) ?></div>
                                <?php endif; ?>
                                <div class="form-text" id="composer-code-hint">Max 20 KB. Snippets run in the browser only when someone clicks Run.</div>
                            </div>
                        </div>

                        <div class="feed-composer-panel" id="composer-project-panel" data-composer-panel="project"<?= $postType === 'project' ? '' : ' hidden' ?>>
                            <div class="mb-3">
                                <label class="form-label" for="composer-title">Project title</label>
                                <input class="form-control<?= $titleError !== '' ? ' is-invalid' : '' ?>" type="text"
                                       id="composer-title" name="title" maxlength="<?= Post::MAX_PROJECT_TITLE_CHARS ?>"
                                       value="<?= e($titleValue) ?>" placeholder="My developer tool"
                                       data-composer-title
                                       <?= $titleError !== '' ? ' aria-invalid="true" aria-describedby="composer-title-error"' : '' ?>
                                       <?= $postType === 'project' ? ' required' : '' ?>>
                                <?php if ($titleError !== ''): ?>
                                    <div class="invalid-feedback d-block" id="composer-title-error"><?= e($titleError) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label class="form-label" for="composer-description">Description</label>
                                <textarea class="form-control<?= $descriptionError !== '' ? ' is-invalid' : '' ?>"
                                          id="composer-description" name="description" rows="3"
                                          maxlength="<?= Post::MAX_PROJECT_DESCRIPTION_CHARS ?>"
                                          placeholder="What does it do, and what did you build it with?"
                                          data-composer-description
                                          <?= $descriptionError !== '' ? ' aria-invalid="true" aria-describedby="composer-description-error"' : '' ?>><?= e($descriptionValue) ?></textarea>
                                <?php if ($descriptionError !== ''): ?>
                                    <div class="invalid-feedback d-block" id="composer-description-error"><?= e($descriptionError) ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label" for="composer-tags">Tags</label>
                                    <input class="form-control<?= $tagsError !== '' ? ' is-invalid' : '' ?>" type="text"
                                           id="composer-tags" name="tags" maxlength="160"
                                           value="<?= e($tagsValue) ?>" placeholder="php, api, tool"
                                           data-composer-tags
                                           <?= $tagsError !== '' ? ' aria-invalid="true" aria-describedby="composer-tags-error"' : ' aria-describedby="composer-tags-hint"' ?>>
                                    <?php if ($tagsError !== ''): ?>
                                        <div class="invalid-feedback d-block" id="composer-tags-error"><?= e($tagsError) ?></div>
                                    <?php endif; ?>
                                    <div class="form-text" id="composer-tags-hint">Optional, comma-separated. Up to <?= Post::MAX_PROJECT_TAGS ?> tags.</div>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label" for="composer-link">Project link</label>
                                    <input class="form-control<?= $linkError !== '' ? ' is-invalid' : '' ?>" type="url"
                                           id="composer-link" name="link" maxlength="<?= Post::MAX_PROJECT_LINK_CHARS ?>"
                                           value="<?= e($linkValue) ?>" placeholder="https://example.com/project"
                                           data-composer-link
                                           <?= $linkError !== '' ? ' aria-invalid="true" aria-describedby="composer-link-error"' : ' aria-describedby="composer-link-hint"' ?>
                                           <?= $postType === 'project' ? ' required' : '' ?>>
                                    <?php if ($linkError !== ''): ?>
                                        <div class="invalid-feedback d-block" id="composer-link-error"><?= e($linkError) ?></div>
                                    <?php endif; ?>
                                    <div class="form-text" id="composer-link-hint">Must start with http:// or https://.</div>
                                </div>
                            </div>
                        </div>

                        <div class="feed-composer-footer">
                            <span class="feed-composer-note">Posts are public.</span>
                            <button class="btn btn-sm btn-dark feed-composer-submit" type="submit">Post</button>
                        </div>
                    </div>
                </div>
            </form>
        <?php else: ?>
            <div class="feed-composer-cta">
                <div class="d-flex align-items-center gap-3">
                    <span class="feed-avatar feed-avatar--v0" aria-hidden="true">R</span>
                    <div>
                        <h2 class="h6 fw-bold mb-1" id="composer-title">Join the conversation</h2>
                        <p class="small text-secondary mb-0">
                            Log in to ask a question, share a runnable snippet or project, and join the discussion.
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
