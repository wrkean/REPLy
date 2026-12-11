<?php

declare(strict_types=1);

namespace Reply;

/**
 * Comments on posts. Member 2 owns this file.
 */
final class Comment
{
    public static function create(string $postId, string $userId, string $body): ?string
    {
        // TODO: validate length, insert.
        return null;
    }

    /** @return array<int, array<string, mixed>> Oldest first. */
    public static function forPost(string $postId): array
    {
        // TODO: join author info.
        return [];
    }

    /** Author of the comment or owner of the post. */
    public static function delete(string $id, string $userId): bool
    {
        // TODO: enforce ownership.
        return false;
    }
}
