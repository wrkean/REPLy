<?php

declare(strict_types=1);

namespace Reply;

/**
 * Follow relationships. Member 2 owns this file.
 */
final class Follow
{
    public static function follow(string $followerId, string $followeeId): bool
    {
        // TODO: insert, ignore duplicates; DB blocks self-follow.
        return false;
    }

    public static function unfollow(string $followerId, string $followeeId): bool
    {
        // TODO: delete.
        return false;
    }

    public static function isFollowing(string $followerId, string $followeeId): bool
    {
        // TODO: exists query.
        return false;
    }

    /** @return array{followers: int, following: int} */
    public static function counts(string $userId): array
    {
        // TODO: two counts.
        return ['followers' => 0, 'following' => 0];
    }
}
