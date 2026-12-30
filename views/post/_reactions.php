<?php

/**
 * Reaction bar for a post card.
 *
 * Counts and the viewer's active reaction come from the database. Changing
 * reactions is not wired up yet, so the controls stay inert for logged-in
 * viewers; guests are sent to the existing login page instead.
 *
 * @var array<string, mixed> $post
 * @var array{username: string, avatar_url: ?string}|null $viewer
 */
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
?>
<div class="feed-reactions" role="group" aria-label="Reactions">
    <?php foreach ($reactionNames as $emoji => $name): ?>
        <?php
        $count = (int) ($reactionCounts[$emoji] ?? 0);
        $active = $viewerReaction === $emoji;
        ?>
        <?php if ($viewer !== null): ?>
            <button class="feed-reaction<?= $active ? ' is-active' : '' ?>" type="button"
                    aria-pressed="<?= $active ? 'true' : 'false' ?>"
                    aria-label="<?= e($name . ' reaction, ' . $count . ($active ? ', selected' : '')) ?>"
                    title="Reactions are not connected yet">
                <span class="feed-reaction-emoji" aria-hidden="true"><?= e($emoji) ?></span>
                <span><?= e((string) $count) ?></span>
            </button>
        <?php else: ?>
            <a class="feed-reaction" href="/login?next=%2F"
               aria-label="<?= e('Log in to react with ' . strtolower($name) . ', ' . $count . ' reactions') ?>">
                <span class="feed-reaction-emoji" aria-hidden="true"><?= e($emoji) ?></span>
                <span><?= e((string) $count) ?></span>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
