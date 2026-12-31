<?php

/**
 * Comments list and form for a post card.
 *
 * @var array<string, mixed> $post
 * @var array{username: string, avatar_url: ?string}|null $viewer
 * @var callable(string): string $initialsOf
 * @var callable(string): int $avatarVariantOf
 * @var string $returnPath Feed URL to return to after posting.
 */
use Reply\Comment;

$postId = (string) ($post['id'] ?? '');
$comments = is_array($post['comments'] ?? null) ? $post['comments'] : [];
$commentCount = count($comments);
$commentForm = is_array($post['comment_form'] ?? null) ? $post['comment_form'] : [];
$commentDraft = (string) ($commentForm['body'] ?? '');
$commentError = (string) ($commentForm['error'] ?? '');
$commentsOpen = !empty($post['comments_open']);
$loginNext = rawurlencode('/#post-' . $postId . '-comments');
?>
<details class="feed-comments" id="post-<?= e($postId) ?>-comments"<?= $commentsOpen ? ' open' : '' ?>>
    <summary class="feed-comments-summary">
        Comments <span class="feed-comments-count">(<?= $commentCount ?>)</span>
    </summary>

    <div class="feed-comments-body">
        <?php if ($comments === []): ?>
            <p class="feed-comments-empty">No comments yet. Start the conversation.</p>
        <?php else: ?>
            <ol class="feed-comment-list">
                <?php foreach ($comments as $comment): ?>
                    <?php
                    $commentId = (string) ($comment['id'] ?? '');
                    $commentAuthor = is_array($comment['author'] ?? null) ? $comment['author'] : [];
                    $commentUsername = (string) ($commentAuthor['username'] ?? 'unknown');
                    $commentAvatarUrl = $commentAuthor['avatar_url'] ?? null;
                    $commentBody = trim((string) ($comment['body'] ?? ''));
                    $commentCreatedAt = (string) ($comment['created_at'] ?? '');
                    $commentTimeLabel = (string) ($comment['time_label'] ?? '');
                    $commentTimeTitle = (string) ($comment['time_title'] ?? '');
                    ?>
                    <li class="feed-comment" id="comment-<?= e($commentId) ?>">
                        <?php if (is_string($commentAvatarUrl) && $commentAvatarUrl !== ''): ?>
                            <img class="feed-avatar feed-avatar--sm feed-avatar--img" src="<?= e($commentAvatarUrl) ?>" alt="" width="30" height="30" loading="lazy">
                        <?php else: ?>
                            <span class="feed-avatar feed-avatar--sm feed-avatar--v<?= $avatarVariantOf($commentUsername) ?>" aria-hidden="true"><?= e($initialsOf($commentUsername)) ?></span>
                        <?php endif; ?>

                        <div class="feed-comment-content">
                            <div class="feed-comment-head">
                                <span class="fw-semibold text-dark">@<?= e($commentUsername) ?></span>
                                <?php if ($commentTimeLabel !== ''): ?>
                                    <span class="feed-post-meta" aria-hidden="true">&middot;</span>
                                    <time class="feed-post-meta" datetime="<?= e($commentCreatedAt) ?>"<?= $commentTimeTitle !== '' ? ' title="' . e($commentTimeTitle) . '"' : '' ?>><?= e($commentTimeLabel) ?></time>
                                <?php endif; ?>
                            </div>
                            <div class="feed-comment-body"><?= nl2br(e($commentBody)) ?></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>

        <?php if ($viewer !== null): ?>
            <form method="post" action="/posts/<?= e(rawurlencode($postId)) ?>/comments" class="feed-comment-form">
                <?= csrf_field() ?>
                <input type="hidden" name="return_to" value="<?= e($returnPath) ?>">
                <label class="visually-hidden" for="comment-body-<?= e($postId) ?>">Write a comment</label>
                <textarea class="form-control feed-comment-input<?= $commentError !== '' ? ' is-invalid' : '' ?>"
                          id="comment-body-<?= e($postId) ?>" name="body" rows="2"
                          maxlength="<?= Comment::MAX_BODY_CHARS ?>"
                          placeholder="Add a comment..."
                          data-comment-input
                          <?= $commentError !== '' ? ' aria-invalid="true" aria-describedby="comment-error-' . e($postId) . '"' : '' ?>
                          required><?= e($commentDraft) ?></textarea>
                <?php if ($commentError !== ''): ?>
                    <div class="invalid-feedback d-block" id="comment-error-<?= e($postId) ?>"><?= e($commentError) ?></div>
                <?php endif; ?>
                <div class="feed-comment-form-actions">
                    <span class="feed-post-meta"><?= number_format(Comment::MAX_BODY_CHARS) ?> characters max</span>
                    <button class="btn btn-sm btn-dark feed-comment-submit" type="submit">Post comment</button>
                </div>
            </form>
        <?php else: ?>
            <p class="feed-comment-login">
                <a href="/login?next=<?= e($loginNext) ?>">Log in</a> to join the discussion.
            </p>
        <?php endif; ?>
    </div>
</details>
