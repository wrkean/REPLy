<?php

/**
 * Reusable feed post card for code snippets, text posts, and project posts.
 *
 * Rows come from Post::feedPage().
 *
 * @var array<string, mixed> $post
 * @var array{username: string, avatar_url: ?string}|null $viewer
 * @var callable(string): string $initialsOf
 * @var callable(string): int $avatarVariantOf
 * @var string $returnPath
 */
$postId = (string) ($post['id'] ?? '');
$returnPath = is_string($returnPath ?? null) && $returnPath !== '' ? $returnPath : '/';
$rawKind = (string) ($post['kind'] ?? 'code');
$kind = $rawKind === 'project' ? 'project' : 'code';
$rawCode = (string) ($post['code'] ?? '');
$isText = $rawKind === 'text'
    || !empty($post['is_text'])
    || ($kind === 'code' && trim($rawCode) === '');
$typeClass = $kind === 'project' ? 'project' : ($isText ? 'text' : 'code');
$typeLabel = $typeClass === 'project' ? 'Project' : ($typeClass === 'text' ? 'Text' : 'Code');
$author = is_array($post['author'] ?? null) ? $post['author'] : [];
$authorId = (string) ($author['id'] ?? '');
$authorUsername = (string) ($author['username'] ?? 'unknown');
$authorAvatarUrl = $author['avatar_url'] ?? null;
$isOwn = !empty($post['is_own']);
$isFollowing = !empty($post['following']);
$createdAt = (string) ($post['created_at'] ?? '');
$timeLabel = (string) ($post['time_label'] ?? '');
$timeTitle = (string) ($post['time_title'] ?? '');
$body = trim((string) ($post['body'] ?? ''));
$commentCount = (int) ($post['comment_count'] ?? 0);
$latestComment = is_array($post['latest_comment'] ?? null) ? $post['latest_comment'] : null;
$languageLabels = [
    'javascript' => 'JavaScript',
    'python' => 'Python',
    'c' => 'C',
    'php' => 'PHP',
];
?>
<article class="card feed-post" id="post-<?= e($postId) ?>" data-kind="<?= e($typeClass) ?>" aria-labelledby="post-<?= e($postId) ?>-author">
    <div class="card-body">
        <header class="d-flex align-items-start gap-3 feed-post-header">
            <?php if (is_string($authorAvatarUrl) && $authorAvatarUrl !== ''): ?>
                <img class="feed-avatar feed-avatar--img" src="<?= e($authorAvatarUrl) ?>" alt="" width="44" height="44" loading="lazy">
            <?php else: ?>
                <span class="feed-avatar feed-avatar--v<?= $avatarVariantOf($authorUsername) ?>" aria-hidden="true"><?= e($initialsOf($authorUsername)) ?></span>
            <?php endif; ?>

            <div class="flex-grow-1 feed-min-0">
                <div class="feed-post-heading">
                    <span class="feed-post-author" id="post-<?= e($postId) ?>-author">@<?= e($authorUsername) ?></span>
                </div>
                <div class="feed-post-meta-row">
                    <time class="feed-post-meta" datetime="<?= e($createdAt) ?>"<?= $timeTitle !== '' ? ' title="' . e($timeTitle) . '"' : '' ?>><?= e($timeLabel) ?></time>
                    <span class="feed-kind feed-kind--<?= e($typeClass) ?>">
                        <?php if ($typeClass === 'code'): ?>
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <path d="m5.5 4.5-3 3.5 3 3.5"/>
                                <path d="m10.5 4.5 3 3.5-3 3.5"/>
                            </svg>
                        <?php elseif ($typeClass === 'project'): ?>
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <path d="M2 4.8A1.8 1.8 0 0 1 3.8 3h2.7l1.5 1.5h4.2A1.8 1.8 0 0 1 14 6.3v4.9A1.8 1.8 0 0 1 12.2 13H3.8A1.8 1.8 0 0 1 2 11.2z"/>
                            </svg>
                        <?php else: ?>
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" aria-hidden="true" focusable="false">
                                <path d="M3 4.5h10"/>
                                <path d="M3 8h10"/>
                                <path d="M3 11.5h6"/>
                            </svg>
                        <?php endif; ?>
                        <span><?= e($typeLabel) ?></span>
                    </span>
                    <?php if ($isOwn): ?>
                        <span class="feed-own-label">Your post</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                <?php if (!$isOwn): ?>
                    <?php if ($viewer !== null): ?>
                        <form class="feed-follow-form" method="post" action="/users/<?= e(rawurlencode($authorId)) ?>/follow">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="<?= $isFollowing ? 'unfollow' : 'follow' ?>">
                            <input type="hidden" name="return_to" value="<?= e($returnPath) ?>">
                            <button class="btn btn-sm <?= $isFollowing ? 'btn-outline-secondary' : 'btn-dark' ?> feed-follow-btn" type="submit"
                                    aria-label="<?= e(($isFollowing ? 'Unfollow @' : 'Follow @') . $authorUsername) ?>"
                                    title="<?= e($isFollowing ? 'Unfollow @' . $authorUsername : 'Follow @' . $authorUsername) ?>"><?= $isFollowing ? 'Following' : 'Follow' ?></button>
                        </form>
                    <?php else: ?>
                        <a class="btn btn-sm btn-outline-dark feed-follow-btn" href="/login?next=<?= e(rawurlencode('/#post-' . $postId)) ?>">Follow</a>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($isOwn && $viewer !== null): ?>
                    <?php
                    $deleteLabel = $kind === 'project'
                        ? (string) ($post['title'] ?? 'Untitled project')
                        : ($body !== '' ? $body : 'Code snippet');
                    if (mb_strlen($deleteLabel, 'UTF-8') > 80) {
                        $deleteLabel = mb_substr($deleteLabel, 0, 77, 'UTF-8') . '...';
                    }
                    ?>
                    <div class="dropdown">
                        <button class="feed-more-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                aria-label="Actions for your post">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">
                                <circle cx="5" cy="12" r="1.7"/>
                                <circle cx="12" cy="12" r="1.7"/>
                                <circle cx="19" cy="12" r="1.7"/>
                            </svg>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <button class="dropdown-item text-danger" type="button"
                                        data-bs-toggle="modal" data-bs-target="#deletePostModal"
                                        data-delete-post-action="/posts/<?= e(rawurlencode($postId)) ?>/delete"
                                        data-delete-post-label="<?= e($deleteLabel) ?>">Delete post</button>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </header>

        <div class="feed-post-content">
            <?php if ($body !== ''): ?>
                <p class="feed-post-body"><?= nl2br(e($body)) ?></p>
            <?php endif; ?>

            <?php if ($kind === 'code' && !$isText): ?>
                <?php
                $language = (string) ($post['language'] ?? '');
                $languageLabel = $languageLabels[$language] ?? ucfirst($language);
                $languageClass = isset($languageLabels[$language]) ? $language : 'other';
                $code = rtrim($rawCode, "\r\n");
                $codeLines = preg_split('/\R/u', $code) ?: [];
                $previewLimit = 12;
                $totalLines = count($codeLines);
                $remainingLines = max(0, $totalLines - $previewLimit);
                $previewLines = array_slice($codeLines, 0, $previewLimit);
                $previewCode = implode("\n", $previewLines);
                ?>
                <div class="feed-code"<?= $viewer !== null ? ' data-run-code data-language="' . e($language) . '" data-code="' . e($code) . '"' : '' ?>>
                    <div class="feed-code-head">
                        <span class="feed-code-meta">
                            <span class="feed-lang feed-lang--<?= e($languageClass) ?>">
                                <span class="feed-lang-dot" aria-hidden="true"></span>
                                <?= e($languageLabel) ?>
                            </span>
                            <span class="feed-code-linecount"><?= $totalLines ?> <?= $totalLines === 1 ? 'line' : 'lines' ?></span>
                        </span>

                        <div class="feed-run-actions">
                            <?php if ($viewer !== null): ?>
                                <button class="feed-run-btn feed-run-btn--ghost feed-copy-btn" type="button" data-copy-code
                                        aria-label="<?= e('Copy ' . $languageLabel . ' snippet by @' . $authorUsername) ?>">
                                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"
                                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                        <rect x="5.5" y="5.5" width="7.5" height="7.5" rx="1.2"/>
                                        <path d="M10.5 5.5V4.2A1.2 1.2 0 0 0 9.3 3H4.2A1.2 1.2 0 0 0 3 4.2v5.1a1.2 1.2 0 0 0 1.2 1.2h1.3"/>
                                    </svg>
                                    <span data-copy-label>Copy</span>
                                </button>
                                <button class="feed-run-btn" type="button" data-run-btn
                                        aria-label="<?= e('Run ' . $languageLabel . ' snippet by @' . $authorUsername) ?>">
                                    <svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false">
                                        <path d="M5 3.5v9l7-4.5z"/>
                                    </svg>
                                    Run
                                </button>
                                <button class="feed-run-btn feed-run-btn--stop" type="button" data-run-stop hidden
                                        aria-label="<?= e('Stop ' . $languageLabel . ' snippet by @' . $authorUsername) ?>">
                                    Stop
                                </button>
                            <?php else: ?>
                                <a class="feed-run-btn feed-run-btn--ghost" href="/login?next=%2F">Log in to run</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="feed-code-body">
                        <?php if ($previewLines !== []): ?>
                            <pre class="feed-code-gutter" aria-hidden="true"><?= e(implode("\n", range(1, count($previewLines)))) ?></pre>
                        <?php endif; ?>
                        <pre class="feed-code-pre"><code><?= e($previewCode) ?></code></pre>
                    </div>

                    <?php if ($remainingLines > 0): ?>
                        <div class="feed-code-more">
                            + <?= $remainingLines ?> more <?= $remainingLines === 1 ? 'line' : 'lines' ?> in the full snippet
                        </div>
                    <?php endif; ?>
                </div>
                <?php if ($viewer !== null): ?>
                    <div class="feed-run-panel" data-run-panel hidden>
                        <div class="feed-run-panel-head">
                            <span class="feed-run-panel-title">Output</span>
                            <span class="feed-run-state" data-run-state aria-live="polite"></span>
                        </div>
                        <pre class="feed-run-output" data-run-output></pre>
                    </div>
                <?php endif; ?>
            <?php elseif ($kind === 'project'): ?>
                <?php
                $title = (string) ($post['title'] ?? 'Untitled project');
                $description = trim((string) ($post['description'] ?? ''));
                $tags = is_array($post['tags'] ?? null) ? $post['tags'] : [];
                $link = (string) ($post['link'] ?? '');
                $hasSafeLink = preg_match('#^https?://#i', $link) === 1;
                ?>
                <div class="feed-project">
                    <div class="feed-project-top">
                        <span class="feed-project-icon" aria-hidden="true">
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4"
                                 stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                <path d="M2 4.8A1.8 1.8 0 0 1 3.8 3h2.7l1.5 1.5h4.2A1.8 1.8 0 0 1 14 6.3v4.9A1.8 1.8 0 0 1 12.2 13H3.8A1.8 1.8 0 0 1 2 11.2z"/>
                            </svg>
                        </span>
                        <h2 class="feed-project-title"><?= e($title) ?></h2>
                    </div>

                    <?php if ($description !== ''): ?>
                        <p class="feed-project-description"><?= nl2br(e($description)) ?></p>
                    <?php endif; ?>

                    <?php if ($tags !== []): ?>
                        <div class="feed-tags" aria-label="Project tags">
                            <?php foreach ($tags as $tag): ?>
                                <?php if (is_string($tag) && $tag !== ''): ?>
                                    <a class="feed-tag" href="/?tag=<?= e(rawurlencode($tag)) ?>">#<?= e($tag) ?></a>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($hasSafeLink): ?>
                        <a class="btn btn-sm btn-outline-dark feed-project-link" href="<?= e($link) ?>"
                           target="_blank" rel="noopener noreferrer">
                            View project
                            <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5"
                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                <path d="M6 3.5h6.5V10"/>
                                <path d="M12.5 3.5 5 11"/>
                            </svg>
                            <span class="visually-hidden">(opens in a new tab)</span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="feed-post-footer">
        <div class="feed-actions">
            <?php require __DIR__ . '/_reactions.php'; ?>

            <a class="feed-comment-count feed-comment-count-link" href="#post-<?= e($postId) ?>-comments">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M21 11.5a8 8 0 0 1-8 8H5l-2 2V11.5a8 8 0 0 1 8-8h2a8 8 0 0 1 8 8z"/>
                </svg>
                <?= $commentCount ?> <?= $commentCount === 1 ? 'comment' : 'comments' ?>
            </a>
        </div>

        <?php if ($commentCount > 0 && $latestComment !== null): ?>
            <?php
            $commentUsername = (string) ($latestComment['username'] ?? 'unknown');
            $commentBody = trim((string) ($latestComment['body'] ?? ''));
            $commentCreatedAt = (string) ($latestComment['created_at'] ?? '');
            $commentTimeLabel = (string) ($latestComment['time_label'] ?? '');
            $commentTimeTitle = (string) ($latestComment['time_title'] ?? '');
            ?>
            <div class="feed-comments-preview">
                <span class="feed-avatar feed-avatar--sm feed-avatar--v<?= $avatarVariantOf($commentUsername) ?>" aria-hidden="true"><?= e($initialsOf($commentUsername)) ?></span>
                <div class="feed-comment-text">
                    <span class="fw-semibold text-dark">@<?= e($commentUsername) ?></span>
                    <?php if ($commentTimeLabel !== ''): ?>
                        <span class="feed-post-meta">&middot;</span>
                        <time class="feed-post-meta" datetime="<?= e($commentCreatedAt) ?>"<?= $commentTimeTitle !== '' ? ' title="' . e($commentTimeTitle) . '"' : '' ?>><?= e($commentTimeLabel) ?></time>
                    <?php endif; ?>
                    <?php if ($commentBody !== ''): ?>
                        <div class="feed-comment-body-text"><?= e($commentBody) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php require __DIR__ . '/_comments.php'; ?>
    </div>
</article>
