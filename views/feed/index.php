<?php

/**
 * Feed page shell (Phase 2 visual preview).
 *
 * @var array{username: string, avatar_url: ?string}|null $viewer
 * @var list<array<string, mixed>> $posts
 * @var array<string, int> $popularTags
 * @var string $activeNav One of: feed, following, projects.
 * @var string|null $activeTab One of: everyone, following, projects; null when a tag filter is active.
 * @var string $activeTag Active tag filter, or an empty string.
 * @var bool $showFollowingPrompt True when a guest opens the Following tab.
 * @var bool $hasOwnPost True when an own sample post is visible on the page.
 */
$initialsOf = static function (string $username): string {
    $clean = preg_replace('/[^A-Za-z0-9]/', '', $username) ?? '';

    return strtoupper(substr($clean !== '' ? $clean : '?', 0, 2));
};
$avatarVariantOf = static function (string $username): int {
    return (int) (sprintf('%u', crc32($username)) % 5);
};
$isLoggedIn = $viewer !== null;
?>
<link rel="stylesheet" href="/assets/css/feed.css">

<div class="feed-page">
    <div class="row g-4">
        <?php require __DIR__ . '/_sidebar-left.php'; ?>

        <section class="col-12 col-lg-10 col-xl-7 feed-main" aria-labelledby="feed-heading">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                <div>
                    <h1 class="h3 fw-bold mb-1" id="feed-heading">Community feed</h1>
                    <p class="text-secondary mb-0">Runnable snippets and projects from the REPLy community.</p>
                </div>
            </div>

            <div class="feed-preview-notice mb-3" role="note">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 11v5"/>
                    <path d="M12 7.5h.01"/>
                </svg>
                <span>
                    <strong>Interface preview</strong> &mdash; these are sample posts. Posting, reactions,
                    comments, follows, and deletion are not connected to the database yet.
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

            <?php require __DIR__ . '/_composer.php'; ?>

            <div class="feed-list d-flex flex-column gap-3 mt-3">
                <?php if ($posts !== []): ?>
                    <?php foreach ($posts as $post): ?>
                        <?php require dirname(__DIR__) . '/post/_card.php'; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="feed-empty">
                        <div class="card-body px-3 py-5 text-center">
                            <div class="feed-empty-icon" aria-hidden="true">
                                <?php if ($showFollowingPrompt): ?>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                         stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                        <circle cx="9" cy="8" r="3"/>
                                        <path d="M3.5 20c.4-3.2 2.4-5 5.5-5s5.1 1.8 5.5 5"/>
                                        <path d="M16 5.5a3 3 0 0 1 0 5.8"/>
                                        <path d="M17.5 15.2c1.7.6 2.7 2.1 3 4.3"/>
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
                                <h2 class="h5 fw-bold">Follow developers to build your feed</h2>
                                <p class="text-secondary mb-3">
                                    Log in to follow people and see their latest snippets and projects here.
                                </p>
                                <a class="btn btn-sm btn-dark" href="/login?next=<?= e(rawurlencode('/?tab=following')) ?>">Log in to follow</a>
                            <?php elseif ($activeTag !== ''): ?>
                                <h2 class="h5 fw-bold">No projects tagged #<?= e($activeTag) ?> yet</h2>
                                <p class="text-secondary mb-3">Try another tag or browse the full feed.</p>
                                <a class="btn btn-sm btn-dark" href="/">Browse all posts</a>
                            <?php else: ?>
                                <h2 class="h5 fw-bold">Nothing here yet</h2>
                                <p class="text-secondary mb-3">Be the first to share a runnable snippet or project with the community.</p>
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

            <?php if ($posts !== []): ?>
                <p class="feed-end text-center mt-4 mb-0">You&rsquo;re all caught up.</p>
            <?php endif; ?>
        </section>

        <?php require __DIR__ . '/_sidebar-right.php'; ?>
    </div>
</div>

<?php if ($hasOwnPost && $isLoggedIn): ?>
    <div class="modal fade" id="deletePostModal" tabindex="-1" aria-labelledby="deletePostModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0">
                <div class="modal-header border-0 pb-0">
                    <h2 class="h5 modal-title fw-bold" id="deletePostModalLabel">Delete this post?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-secondary mb-2">
                        This would remove the post, its comments, and its reactions. This action cannot be undone.
                    </p>
                    <p class="small text-secondary mb-0">
                        Preview only &mdash; deletion will be enabled when the backend is connected.
                    </p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-sm btn-danger" disabled>Delete post</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
