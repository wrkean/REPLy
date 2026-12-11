<?php

declare(strict_types=1);

namespace Reply;

/**
 * Reactions 👍 🔥 🐛 💡 – one per user per post. Member 2 owns this file.
 */
final class Reaction
{
    public const EMOJI = ['👍', '🔥', '🐛', '💡'];

    /** Toggle: adds it, or removes it if the user already reacted. */
    public static function toggle(string $postId, string $userId, string $emoji): bool
    {
        // TODO: validate emoji, insert ... on conflict do nothing / delete.
        return false;
    }

    /** @return array<string, int> emoji => count */
    public static function countsFor(string $postId): array
    {
        // TODO: group by emoji.
        return [];
    }
}
