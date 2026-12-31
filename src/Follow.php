<?php

declare(strict_types=1);

namespace Reply;

/**
 * Follow relationships. Member 2 owns this file.
 */
final class Follow
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD';

    /** @var array<string, string> Validation errors from the last call. */
    private static array $errors = [];

    /** @return array<string, string> */
    public static function errors(): array
    {
        return self::$errors;
    }

    public static function follow(string $followerId, string $followeeId): bool
    {
        self::$errors = [];
        if (!self::validatePair($followerId, $followeeId)) {
            return false;
        }

        $stmt = Database::connection()->prepare(
            'insert into follows (follower_id, followee_id) values (?, ?)
             on conflict (follower_id, followee_id) do nothing'
        );
        $stmt->execute([$followerId, $followeeId]);

        return $stmt->rowCount() > 0;
    }

    public static function unfollow(string $followerId, string $followeeId): bool
    {
        self::$errors = [];
        if (!self::validatePair($followerId, $followeeId)) {
            return false;
        }

        $stmt = Database::connection()->prepare(
            'delete from follows where follower_id = ? and followee_id = ?'
        );
        $stmt->execute([$followerId, $followeeId]);

        return $stmt->rowCount() > 0;
    }

    public static function isFollowing(string $followerId, string $followeeId): bool
    {
        if (
            !preg_match(self::UUID_PATTERN, $followerId)
            || !preg_match(self::UUID_PATTERN, $followeeId)
            || $followerId === $followeeId
        ) {
            return false;
        }

        $stmt = Database::connection()->prepare(
            'select 1 from follows where follower_id = ? and followee_id = ? limit 1'
        );
        $stmt->execute([$followerId, $followeeId]);

        return $stmt->fetchColumn() !== false;
    }

    /** @return array{followers: int, following: int} */
    public static function counts(string $userId): array
    {
        if (!preg_match(self::UUID_PATTERN, $userId)) {
            return ['followers' => 0, 'following' => 0];
        }

        $stmt = Database::connection()->prepare(
            'select
                (select count(*)::int from follows where followee_id = ?) as followers,
                (select count(*)::int from follows where follower_id = ?) as following'
        );
        $stmt->execute([$userId, $userId]);
        $row = $stmt->fetch();

        return [
            'followers' => (int) ($row['followers'] ?? 0),
            'following' => (int) ($row['following'] ?? 0),
        ];
    }

    /** Validate both sides of a follow relationship and ensure both users exist. */
    private static function validatePair(string $followerId, string $followeeId): bool
    {
        if (!preg_match(self::UUID_PATTERN, $followerId)) {
            self::$errors['form'] = 'Log in to follow developers.';
            return false;
        }

        if (!preg_match(self::UUID_PATTERN, $followeeId)) {
            self::$errors['form'] = 'That user does not exist.';
            return false;
        }

        if ($followerId === $followeeId) {
            self::$errors['form'] = 'You cannot follow yourself.';
            return false;
        }

        $check = Database::connection()->prepare('select id from users where id in (?, ?)');
        $check->execute([$followerId, $followeeId]);
        $existingUsers = $check->fetchAll(\PDO::FETCH_COLUMN);
        if (count($existingUsers) < 2) {
            self::$errors['form'] = in_array($followeeId, $existingUsers, true)
                ? 'Log in to follow developers.'
                : 'That user does not exist.';
            return false;
        }

        return true;
    }
}
