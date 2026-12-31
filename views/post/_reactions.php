<?php

/**
 * Reaction bar for a post card.
 *
 * Counts and the viewer's active reaction come from the database. Logged-in
 * viewers submit a reaction through a CSRF-protected form; guests are sent to
 * the existing login page instead.
 *
 * @var array<string, mixed> $post
 * @var array{username: string, avatar_url: ?string}|null $viewer
 * @var string $returnPath
 */
$postId = (string) ($post['id'] ?? '');
$returnPath = is_string($returnPath ?? null) && $returnPath !== '' ? $returnPath : '/';
$reactionNames = [
    '👍' => 'Thumbs up',
    '🔥' => 'Fire',
    '🐛' => 'Bug',
    '💡' => 'Light bulb',
];
$reactionCounts = is_array($post['reaction_counts'] ?? null) ? $post['reaction_counts'] : [];
$viewerReaction = $viewer !== null && is_string($post['viewer_reaction'] ?? null)
    ? $post['viewer_reaction']
    : null;
$loginNext = rawurlencode('/#post-' . $postId);
?>
<div class="feed-reactions" role="group" aria-label="Reactions">
    <?php foreach ($reactionNames as $emoji => $name): ?>
        <?php
        $count = (int) ($reactionCounts[$emoji] ?? 0);
        $active = $viewerReaction === $emoji;
        ?>
        <?php if ($viewer !== null): ?>
            <form class="feed-reaction-form" method="post" action="/posts/<?= e(rawurlencode($postId)) ?>/reactions">
                <?= csrf_field() ?>
                <input type="hidden" name="emoji" value="<?= e($emoji) ?>">
                <input type="hidden" name="return_to" value="<?= e($returnPath) ?>">
                <button class="feed-reaction<?= $active ? ' is-active' : '' ?>" type="submit"
                        aria-pressed="<?= $active ? 'true' : 'false' ?>"
                        aria-label="<?= e($name . ' reaction, ' . $count . ($active ? ', selected' : '')) ?>"
                        title="<?= e($active ? 'Remove your ' . strtolower($name) . ' reaction' : 'React with ' . strtolower($name)) ?>">
                    <span class="feed-reaction-emoji" aria-hidden="true"><?= e($emoji) ?></span>
                    <span><?= e((string) $count) ?></span>
                </button>
            </form>
        <?php else: ?>
            <a class="feed-reaction" href="/login?next=<?= e($loginNext) ?>"
               aria-label="<?= e('Log in to react with ' . strtolower($name) . ', ' . $count . ' reactions') ?>">
                <span class="feed-reaction-emoji" aria-hidden="true"><?= e($emoji) ?></span>
                <span><?= e((string) $count) ?></span>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
