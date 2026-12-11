<?php

declare(strict_types=1);

namespace Reply;

/**
 * Posts: runnable code snippets and shared projects. Member 2 owns this file.
 */
final class Post
{
    /** Returns the new post id. */
    public static function createCode(string $userId, string $body, string $code, string $language): ?string
    {
        // TODO: validate language (javascript|python|c|php), size cap, insert.
        return null;
    }

    /** @param string[] $tags */
    public static function createProject(string $userId, string $title, string $description, array $tags, string $link): ?string
    {
        // TODO: validate title/link, insert.
        return null;
    }

    public static function find(string $id): ?array
    {
        // TODO: join author info.
        return null;
    }

    /** Only the owner may delete. */
    public static function delete(string $id, string $userId): bool
    {
        // TODO: delete where id = ? and user_id = ?.
        return false;
    }

    /** @return array<int, array<string, mixed>> */
    public static function feed(?string $viewerId, int $page = 1, int $perPage = 20): array
    {
        // TODO: newest first, paginated; optionally only followed authors.
        return [];
    }
}
