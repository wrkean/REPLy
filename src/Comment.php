<?php

declare(strict_types=1);

namespace Reply;

/**
 * Comments on posts. Member 2 owns this file.
 */
final class Comment
{
    /** Maximum comment length in characters. */
    public const MAX_BODY_CHARS = 1000;

    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD';

    /** @var array<string, string> Validation errors from the last create call. */
    private static array $errors = [];

    /** @return array<string, string> */
    public static function errors(): array
    {
        return self::$errors;
    }

    public static function create(string $postId, string $userId, string $body): ?string
    {
        self::$errors = [];

        if (!preg_match(self::UUID_PATTERN, $userId)) {
            self::$errors['form'] = 'Log in to comment.';
            return null;
        }

        if (!preg_match(self::UUID_PATTERN, $postId)) {
            self::$errors['form'] = 'That post does not exist.';
            return null;
        }

        $body = trim(str_replace(["\r\n", "\r"], "\n", $body));
        if (str_contains($body, "\0") || !mb_check_encoding($body, 'UTF-8')) {
            self::$errors['body'] = 'Comment contains invalid characters.';
            return null;
        }

        if ($body === '') {
            self::$errors['body'] = 'Write a comment first.';
            return null;
        }

        if (mb_strlen($body, 'UTF-8') > self::MAX_BODY_CHARS) {
            self::$errors['body'] = 'Keep comments to ' . number_format(self::MAX_BODY_CHARS) . ' characters or fewer.';
            return null;
        }

        $pdo = Database::connection();

        $check = $pdo->prepare('select 1 from posts where id = ? limit 1');
        $check->execute([$postId]);
        if ($check->fetchColumn() === false) {
            self::$errors['form'] = 'That post no longer exists.';
            return null;
        }

        $stmt = $pdo->prepare(
            'insert into comments (post_id, user_id, body) values (?, ?, ?) returning id'
        );
        $stmt->execute([$postId, $userId, $body]);
        $id = $stmt->fetchColumn();

        return is_string($id) && $id !== '' ? $id : null;
    }

    /** @return array<int, array<string, mixed>> Oldest first. */
    public static function forPost(string $postId): array
    {
        if (!preg_match(self::UUID_PATTERN, $postId)) {
            return [];
        }

        return self::fetchRows('where c.post_id = ?', [$postId]);
    }

    /**
     * Comments for several posts in one query, grouped by post id and oldest first.
     *
     * @param array<int, string> $postIds
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function forPosts(array $postIds): array
    {
        $validIds = [];
        foreach ($postIds as $postId) {
            if (is_string($postId) && preg_match(self::UUID_PATTERN, $postId)) {
                $validIds[$postId] = true;
            }
        }

        if ($validIds === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($validIds), '?'));
        $rows = self::fetchRows("where c.post_id in ({$placeholders})", array_keys($validIds));

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(string) $row['post_id']][] = $row;
        }

        return $grouped;
    }

    /**
     * @param array<int, string> $params
     * @return array<int, array<string, mixed>>
     */
    private static function fetchRows(string $where, array $params): array
    {
        $sql = <<<SQL
select
    c.id,
    c.post_id,
    c.body,
    c.created_at,
    u.id as author_id,
    u.username as author_username,
    u.avatar_url as author_avatar_url
from comments c
join users u on u.id = c.user_id
{$where}
order by c.created_at asc, c.id asc
SQL;

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);

        $comments = [];
        foreach ($stmt->fetchAll() as $row) {
            $comments[] = [
                'id' => (string) $row['id'],
                'post_id' => (string) $row['post_id'],
                'body' => (string) $row['body'],
                'created_at' => (string) $row['created_at'],
                'author' => [
                    'id' => (string) $row['author_id'],
                    'username' => (string) $row['author_username'],
                    'avatar_url' => ($row['author_avatar_url'] ?? null) !== null
                        ? (string) $row['author_avatar_url']
                        : null,
                ],
            ];
        }

        return $comments;
    }

    /** Author of the comment or owner of the post. */
    public static function delete(string $id, string $userId): bool
    {
        // TODO: enforce ownership.
        return false;
    }
}
