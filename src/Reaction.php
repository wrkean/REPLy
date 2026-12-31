<?php

declare(strict_types=1);

namespace Reply;

/**
 * Reactions 👍 🔥 🐛 💡 – one per user per post. Member 2 owns this file.
 */
final class Reaction
{
    public const EMOJI = ['👍', '🔥', '🐛', '💡'];

    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD';

    /** @var array<string, string> Validation errors from the last toggle call. */
    private static array $errors = [];

    /** @return array<string, string> */
    public static function errors(): array
    {
        return self::$errors;
    }

    /**
     * Toggle: adds it, changes it, or removes it if the user already chose it.
     * Returns true when the reaction is active afterwards, false when removed
     * or rejected (see errors()).
     */
    public static function toggle(string $postId, string $userId, string $emoji): bool
    {
        self::$errors = [];

        if (!in_array($emoji, self::EMOJI, true)) {
            self::$errors['emoji'] = 'Choose a supported reaction.';
            return false;
        }

        if (!preg_match(self::UUID_PATTERN, $userId)) {
            self::$errors['form'] = 'Log in to react to posts.';
            return false;
        }

        if (!preg_match(self::UUID_PATTERN, $postId)) {
            self::$errors['form'] = 'That post does not exist.';
            return false;
        }

        $pdo = Database::connection();

        $check = $pdo->prepare('select 1 from posts where id = ? limit 1');
        $check->execute([$postId]);
        if ($check->fetchColumn() === false) {
            self::$errors['form'] = 'That post no longer exists.';
            return false;
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'select emoji from reactions where post_id = ? and user_id = ? for update'
            );
            $stmt->execute([$postId, $userId]);
            $current = $stmt->fetchColumn();

            if ($current === $emoji) {
                $delete = $pdo->prepare('delete from reactions where post_id = ? and user_id = ?');
                $delete->execute([$postId, $userId]);
                $active = false;
            } elseif ($current !== false) {
                $update = $pdo->prepare(
                    'update reactions set emoji = ?, created_at = now() where post_id = ? and user_id = ?'
                );
                $update->execute([$emoji, $postId, $userId]);
                $active = true;
            } else {
                $insert = $pdo->prepare(
                    'insert into reactions (post_id, user_id, emoji) values (?, ?, ?)
                     on conflict (post_id, user_id) do update
                     set emoji = excluded.emoji, created_at = now()'
                );
                $insert->execute([$postId, $userId, $emoji]);
                $active = true;
            }

            $pdo->commit();

            return $active;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return array<string, int> emoji => count */
    public static function countsFor(string $postId): array
    {
        $counts = array_fill_keys(self::EMOJI, 0);
        if (!preg_match(self::UUID_PATTERN, $postId)) {
            return $counts;
        }

        $stmt = Database::connection()->prepare(
            'select emoji, count(*)::int as cnt from reactions where post_id = ? group by emoji'
        );
        $stmt->execute([$postId]);

        foreach ($stmt->fetchAll() as $row) {
            $emoji = (string) ($row['emoji'] ?? '');
            if (in_array($emoji, self::EMOJI, true)) {
                $counts[$emoji] = (int) ($row['cnt'] ?? 0);
            }
        }

        return $counts;
    }
}
