<?php

/**
 * Feed page shell.
 *
 * @var array{username: string, avatar_url: ?string}|null $viewer
 * @var list<array<string, mixed>> $posts
 * @var array<string, int> $popularTags
 * @var string $activeNav One of: feed, following, projects.
 * @var string|null $activeTab One of: everyone, following, projects; null when a tag filter is active.
 * @var string $activeTag Active tag filter, or an empty string.
 * @var bool $showFollowingPrompt True when a guest opens the Following tab.
 * @var bool $hasOwnPost True when an own post is visible on the page.
 * @var bool $loadError True when the feed could not be loaded from the database.
 * @var int $page Current page number.
 * @var bool $hasMore True when an Older page exists.
 * @var string $returnPath Safe path for post actions on this feed view.
 * @var array{post_type: string, body: string, language: string, code: string, title: string, description: string, tags: string, link: string, errors: array<string, string>} $composer
 */
$initialsOf = static function (string $username): string {
    $clean = preg_replace('/[^A-Za-z0-9]/', '', $username) ?? '';

    return strtoupper(substr($clean !== '' ? $clean : '?', 0, 2));
};
$avatarVariantOf = static function (string $username): int {
    return (int) (sprintf('%u', crc32($username)) % 5);
};
$isLoggedIn = $viewer !== null;

$pageQuery = [];
if ($activeTab !== null && $activeTab !== 'everyone') {
    $pageQuery['tab'] = $activeTab;
}
if ($activeTag !== '') {
    $pageQuery['tag'] = $activeTag;
}
$pageUrl = static function (int $number) use ($pageQuery): string {
    $params = $pageQuery;
    if ($number > 1) {
        $params['page'] = $number;
    }

    return $params === [] ? '/' : '/?' . http_build_query($params);
};
?>
<link rel="stylesheet" href="/assets/css/feed.css">

<div class="feed-page">
    <div class="row g-4">
        <?php require __DIR__ . '/_sidebar-left.php'; ?>

        <section class="col-12 col-lg-10 col-xl-7 feed-main" aria-labelledby="feed-heading">
            <div class="feed-page-header">
                <h1 class="h3 fw-bold feed-title mb-1" id="feed-heading">Community feed</h1>
                <p class="feed-subtitle text-secondary mb-0">Questions, runnable snippets, and projects from the REPLy community.</p>
            </div>

            <div class="feed-preview-notice mb-3" role="note">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 11v5"/>
                    <path d="M12 7.5h.01"/>
                </svg>
                <span class="feed-preview-notice-text">
                    <strong>Live feed</strong> &mdash; posts load from the database. Posting, Run, comments,
                    reactions, follows, and post deletion are connected.
                </span>
            </div>

            <nav class="feed-tabs mb-3" aria-label="Feed filters">
                <a class="nav-link<?= $activeTab === 'everyone' ? ' active' : '' ?>" href="/"<?= $activeTab === 'everyone' ? ' aria-current="page"' : '' ?>>Everyone</a>
                <a class="nav-link<?= $activeTab === 'following' ? ' active' : '' ?>" href="/?tab=following"<?= $activeTab === 'following' ? ' aria-current="page"' : '' ?>>Following</a>
                <a class="nav-link<?= $activeTab === 'projects' ? ' active' : '' ?>" href="/?tab=projects"<?= $activeTab === 'projects' ? ' aria-current="page"' : '' ?>>Projects</a>
            </nav>

            <?php if ($activeTag !== ''): ?>
                <div class="feed-filter-chip mb-3">
                    <span>Showing projects tagged</span>
                    <a class="feed-tag" href="/?tag=<?= e(rawurlencode($activeTag)) ?>">#<?= e($activeTag) ?></a>
                    <a class="small" href="/">Clear filter</a>
                </div>
            <?php endif; ?>

            <?php if ($loadError): ?>
                <div class="feed-state feed-state--error" role="alert">
                    <div class="feed-state-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round" stroke-linejoin="round" focusable="false">
                            <path d="M12 4 3.5 19h17z"/>
                            <path d="M12 9.5v4.5"/>
                            <path d="M12 16.5h.01"/>
                        </svg>
                    </div>
                    <h2 class="h5 fw-bold">We couldn&rsquo;t load the feed</h2>
                    <p>Something went wrong while reading posts. Please try again in a moment.</p>
                    <a class="btn btn-sm btn-dark" href="<?= e($pageUrl($page)) ?>">Try again</a>
                </div>
            <?php else: ?>
                <?php require __DIR__ . '/_composer.php'; ?>

                <div class="feed-list d-flex flex-column gap-3 mt-3">
                    <?php if ($posts !== []): ?>
                        <?php foreach ($posts as $post): ?>
                            <?php require dirname(__DIR__) . '/post/_card.php'; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="feed-empty">
                            <div class="feed-empty-body">
                                <div class="feed-empty-icon" aria-hidden="true">
                                    <?php if ($showFollowingPrompt || ($activeTab === 'following' && $isLoggedIn)): ?>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                             stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                            <circle cx="9" cy="8" r="3"/>
                                            <path d="M3.5 20c.4-3.2 2.4-5 5.5-5s5.1 1.8 5.5 5"/>
                                            <path d="M16 5.5a3 3 0 0 1 0 5.8"/>
                                            <path d="M17.5 15.2c1.7.6 2.7 2.1 3 4.3"/>
                                        </svg>
                                    <?php elseif ($activeTag !== ''): ?>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                             stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                            <path d="M4 10.5V5.5A1.5 1.5 0 0 1 5.5 4h5l9 9-8 8z"/>
                                            <circle cx="8" cy="8" r="1.2"/>
                                        </svg>
                                    <?php else: ?>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                             stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                            <path d="M4 6.5h16v11H8l-4 3z"/>
                                            <path d="M8 10h8"/>
                                            <path d="M8 13.5h5"/>
                                        </svg>
                                    <?php endif; ?>
                                </div>

                                <?php if ($showFollowingPrompt): ?>
                                    <h2 class="feed-empty-title">Follow developers to build your feed</h2>
                                    <p class="feed-empty-copy">
                                        Log in to follow people and see their latest snippets and projects here.
                                    </p>
                                    <a class="btn btn-sm btn-dark" href="/login?next=<?= e(rawurlencode('/?tab=following')) ?>">Log in to follow</a>
                                <?php elseif ($activeTab === 'following' && $isLoggedIn && $page === 1): ?>
                                    <h2 class="feed-empty-title">No posts from people you follow yet</h2>
                                    <p class="feed-empty-copy">
                                        When you follow other developers, their snippets and projects will show up here.
                                    </p>
                                    <a class="btn btn-sm btn-dark" href="/">Browse everyone</a>
                                <?php elseif ($activeTag !== ''): ?>
                                    <h2 class="feed-empty-title">No projects tagged #<?= e($activeTag) ?> yet</h2>
                                    <p class="feed-empty-copy">Try another tag or browse the full feed.</p>
                                    <a class="btn btn-sm btn-dark" href="/">Browse all posts</a>
                                <?php elseif ($page > 1): ?>
                                    <h2 class="feed-empty-title">No more posts</h2>
                                    <p class="feed-empty-copy">You have reached the end of the feed.</p>
                                    <a class="btn btn-sm btn-dark" href="<?= e($pageUrl(1)) ?>">Back to latest posts</a>
                                <?php else: ?>
                                    <h2 class="feed-empty-title">Nothing here yet</h2>
                                    <p class="feed-empty-copy">Be the first to share a question, runnable snippet, or project with the community.</p>
                                    <?php if ($isLoggedIn): ?>
                                        <a class="btn btn-sm btn-dark" href="#composer">Share a post</a>
                                    <?php else: ?>
                                        <a class="btn btn-sm btn-dark" href="/login?next=%2F">Log in to post</a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($posts !== [] && ($page > 1 || $hasMore)): ?>
                    <nav class="feed-pagination d-flex justify-content-center mt-4" aria-label="Feed pagination">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>">
                                <?php if ($page > 1): ?>
                                    <a class="page-link" href="<?= e($pageUrl($page - 1)) ?>" rel="prev">Newer</a>
                                <?php else: ?>
                                    <span class="page-link">Newer</span>
                                <?php endif; ?>
                            </li>
                            <li class="page-item disabled"><span class="page-link">Page <?= $page ?></span></li>
                            <li class="page-item<?= $hasMore ? '' : ' disabled' ?>">
                                <?php if ($hasMore): ?>
                                    <a class="page-link" href="<?= e($pageUrl($page + 1)) ?>" rel="next">Older</a>
                                <?php else: ?>
                                    <span class="page-link">Older</span>
                                <?php endif; ?>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

                <?php if ($posts !== [] && !$hasMore): ?>
                    <p class="feed-end text-center mt-4 mb-0">You&rsquo;re all caught up.</p>
                <?php endif; ?>
            <?php endif; ?>
        </section>

        <?php require __DIR__ . '/_sidebar-right.php'; ?>
    </div>
</div>

<?php if (!$loadError): ?>
    <?php if ($isLoggedIn): ?>
        <script src="/assets/js/runner.js"></script>
    <?php endif; ?>
    <script src="/assets/js/feed.js"></script>
<?php endif; ?>

<?php if ($hasOwnPost && $isLoggedIn): ?>
    <div class="modal fade" id="deletePostModal" tabindex="-1" aria-labelledby="deletePostModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 feed-modal-content">
                <form method="post" action="" data-delete-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="return_to" value="<?= e($returnPath ?? '/') ?>">
                    <div class="modal-header border-0 pb-0">
                        <h2 class="h5 modal-title fw-bold" id="deletePostModalLabel">Delete this post?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small fw-semibold text-dark mb-2" data-delete-post-label hidden></p>
                        <p class="text-secondary mb-2">
                            This will permanently remove the post, its comments, and its reactions. This action cannot be undone.
                        </p>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-danger">Delete post</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>
