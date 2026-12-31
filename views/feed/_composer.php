<?php

/**
 * Create-post form for logged-in users (text posts and code snippets).
 *
 * @var array{username: string, avatar_url: ?string}|null $viewer
 * @var array{post_type: string, body: string, language: string, code: string, errors: array<string, string>} $composer
 * @var callable(string): string $initialsOf
 * @var callable(string): int $avatarVariantOf
 */
use Reply\Post;

$postType = ($composer['post_type'] ?? 'text') === 'code' ? 'code' : 'text';
$bodyValue = (string) ($composer['body'] ?? '');
$codeValue = (string) ($composer['code'] ?? '');
$languageValue = (string) ($composer['language'] ?? 'javascript');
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
$bodyPlaceholder = $postType === 'code'
    ? 'Explain what your code does (optional)...'
    : 'Ask a programming question, share a tip, or start a discussion...';
?>
<section class="card feed-composer" id="composer" aria-labelledby="composer-title">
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
                        </div>
                        <?php if ($typeError !== ''): ?>
                            <div class="invalid-feedback d-block"><?= e($typeError) ?></div>
                        <?php endif; ?>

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
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <label class="form-label mb-0" for="composer-code-input">Code</label>
                                    <span class="small text-secondary" data-code-size aria-live="polite">0 B / 20 KB</span>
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

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3">
                            <span class="small text-secondary">Posts are public.</span>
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
