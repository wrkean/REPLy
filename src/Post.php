<?php

declare(strict_types=1);

namespace Reply;

use PDO;

/**
 * Posts: runnable code snippets and shared projects. Member 2 owns this file.
 */
final class Post
{
    /** Sentinel used for guests so viewer joins never match a real user. */
    private const NO_VIEWER_ID = '00000000-0000-0000-0000-000000000000';

    /** Languages supported by the shared in-browser runner. */
    public const LANGUAGES = ['javascript', 'python', 'c', 'php'];

    /** Maximum text body length in characters. */
    public const MAX_BODY_CHARS = 5000;

    /** Maximum code snippet size in bytes (agreed with the runner module). */
    public const MAX_CODE_BYTES = 20 * 1024;

    /** Project sharing limits. */
    public const MAX_PROJECT_TITLE_CHARS = 120;
    public const MAX_PROJECT_DESCRIPTION_CHARS = 2000;
    public const MAX_PROJECT_LINK_CHARS = 2048;
    public const MAX_PROJECT_TAGS = 5;
    public const MAX_TAG_CHARS = 20;

    /**
     * The existing posts schema requires a language on every kind='code' row.
     * Text-only posts use this placeholder with an empty code value; the UI
     * recognizes empty code as a text post and never exposes the language.
     */
    private const TEXT_POST_LANGUAGE = 'javascript';

    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD';

    /** @var array<string, string> Validation errors from the last create call. */
    private static array $errors = [];

    /** @return array<string, string> */
    public static function errors(): array
    {
        return self::$errors;
    }

    /** Create a text-only post. Returns the new post id, or null with errors(). */
    public static function createText(string $userId, string $body): ?string
    {
        self::$errors = [];

        if (!preg_match(self::UUID_PATTERN, $userId)) {
            self::$errors['form'] = 'Log in to share a post.';
            return null;
        }

        $body = self::normalizeText($body);
        $bodyError = self::validateBody($body, true);
        if ($bodyError !== null) {
            self::$errors['body'] = $bodyError;
            return null;
        }

        $stmt = Database::connection()->prepare(
            "insert into posts (user_id, kind, body, code, language) values (?, 'code', ?, '', ?) returning id"
        );
        $stmt->execute([$userId, trim($body), self::TEXT_POST_LANGUAGE]);

        return self::returnedId($stmt);
    }

    /** Returns the new post id, or null with errors(). */
    public static function createCode(string $userId, string $body, string $code, string $language): ?string
    {
        self::$errors = [];

        if (!preg_match(self::UUID_PATTERN, $userId)) {
            self::$errors['form'] = 'Log in to share a post.';
            return null;
        }

        $body = self::normalizeText($body);
        $bodyError = self::validateBody($body, false);
        if ($bodyError !== null) {
            self::$errors['body'] = $bodyError;
        }

        $code = self::normalizeLineEndings($code);
        if (trim($code) === '') {
            self::$errors['code'] = 'Add a code snippet to post.';
        } elseif (strlen($code) > self::MAX_CODE_BYTES) {
            self::$errors['code'] = 'Code must be 20 KB or smaller.';
        } elseif (str_contains($code, "\0") || !mb_check_encoding($code, 'UTF-8')) {
            self::$errors['code'] = 'Code contains invalid characters.';
        }

        if (!in_array($language, self::LANGUAGES, true)) {
            self::$errors['language'] = 'Choose a supported language.';
        }

        if (self::$errors !== []) {
            return null;
        }

        $stmt = Database::connection()->prepare(
            "insert into posts (user_id, kind, body, code, language) values (?, 'code', ?, ?, ?) returning id"
        );
        $stmt->execute([$userId, trim($body), $code, $language]);

        return self::returnedId($stmt);
    }

    /** Normalize line endings and trim surrounding whitespace. */
    private static function normalizeText(string $value): string
    {
        return trim(self::normalizeLineEndings($value));
    }

    private static function normalizeLineEndings(string $value): string
    {
        return str_replace(["\r\n", "\r"], "\n", $value);
    }

    /** Return a validation message for the body, or null when valid. */
    private static function validateBody(string $body, bool $required): ?string
    {
        if (str_contains($body, "\0") || !mb_check_encoding($body, 'UTF-8')) {
            return 'Post text contains invalid characters.';
        }

        if ($required && $body === '') {
            return 'Write something to post.';
        }

        if (mb_strlen($body, 'UTF-8') > self::MAX_BODY_CHARS) {
            return 'Keep post text to ' . number_format(self::MAX_BODY_CHARS) . ' characters or fewer.';
        }

        return null;
    }

    private static function returnedId(\PDOStatement $stmt): ?string
    {
        $id = $stmt->fetchColumn();

        return is_string($id) && $id !== '' ? $id : null;
    }

    /**
     * Create a project-sharing post. Returns the new post id, or null with errors().
     *
     * @param array<int|string, mixed> $tags
     */
    public static function createProject(string $userId, string $title, string $description, array $tags, string $link): ?string
    {
        self::$errors = [];

        if (!preg_match(self::UUID_PATTERN, $userId)) {
            self::$errors['form'] = 'Log in to share a project.';
            return null;
        }

        $title = str_replace("\n", ' ', self::normalizeText($title));
        if (str_contains($title, "\0") || !mb_check_encoding($title, 'UTF-8')) {
            self::$errors['title'] = 'Project title contains invalid characters.';
        } elseif ($title === '') {
            self::$errors['title'] = 'Add a project title.';
        } elseif (mb_strlen($title, 'UTF-8') > self::MAX_PROJECT_TITLE_CHARS) {
            self::$errors['title'] = 'Keep the project title to ' . number_format(self::MAX_PROJECT_TITLE_CHARS) . ' characters or fewer.';
        }

        $description = self::normalizeText($description);
        if (str_contains($description, "\0") || !mb_check_encoding($description, 'UTF-8')) {
            self::$errors['description'] = 'Project description contains invalid characters.';
        } elseif (mb_strlen($description, 'UTF-8') > self::MAX_PROJECT_DESCRIPTION_CHARS) {
            self::$errors['description'] = 'Keep the project description to ' . number_format(self::MAX_PROJECT_DESCRIPTION_CHARS) . ' characters or fewer.';
        }

        $link = trim($link);
        if (str_contains($link, "\0") || !mb_check_encoding($link, 'UTF-8')) {
            self::$errors['link'] = 'Project link contains invalid characters.';
        } elseif ($link === '') {
            self::$errors['link'] = 'Add a project link.';
        } elseif (mb_strlen($link, 'UTF-8') > self::MAX_PROJECT_LINK_CHARS) {
            self::$errors['link'] = 'Keep the project link to ' . number_format(self::MAX_PROJECT_LINK_CHARS) . ' characters or fewer.';
        } else {
            $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
            $host = parse_url($link, PHP_URL_HOST);
            if (
                !in_array($scheme, ['http', 'https'], true)
                || filter_var($link, FILTER_VALIDATE_URL) === false
                || !is_string($host)
                || $host === ''
            ) {
                self::$errors['link'] = 'Enter a full http:// or https:// project link.';
            }
        }

        $normalizedTags = [];
        $tagError = null;
        foreach ($tags as $tag) {
            if (!is_string($tag)) {
                $tagError = 'Enter project tags as text.';
                break;
            }
            $tag = ltrim(strtolower(trim($tag)), '#');
            if ($tag === '') {
                continue;
            }
            if (
                strlen($tag) > self::MAX_TAG_CHARS
                || preg_match('/^[a-z0-9_-]{1,' . self::MAX_TAG_CHARS . '}$/D', $tag) !== 1
            ) {
                $tagError = 'Tags can use letters, numbers, hyphens, and underscores (up to ' . self::MAX_TAG_CHARS . ' characters).';
                break;
            }
            if (!in_array($tag, $normalizedTags, true)) {
                $normalizedTags[] = $tag;
            }
        }
        if ($tagError === null && count($normalizedTags) > self::MAX_PROJECT_TAGS) {
            $tagError = 'Add up to ' . self::MAX_PROJECT_TAGS . ' tags.';
        }
        if ($tagError !== null) {
            self::$errors['tags'] = $tagError;
        }

        if (self::$errors !== []) {
            return null;
        }

        $tagsLiteral = '{' . implode(',', $normalizedTags) . '}';
        $stmt = Database::connection()->prepare(
            "insert into posts (user_id, kind, body, code, language, title, description, tags, link)
             values (?, 'project', '', null, null, ?, ?, ?::text[], ?)
             returning id"
        );
        $stmt->execute([$userId, $title, $description, $tagsLiteral, $link]);

        return self::returnedId($stmt);
    }

    public static function find(string $id): ?array
    {
        // TODO: join author info.
        return null;
    }

    /** Only the owner may delete. Comments and reactions cascade in the database. */
    public static function delete(string $id, string $userId): bool
    {
        self::$errors = [];

        if (!preg_match(self::UUID_PATTERN, $id)) {
            self::$errors['form'] = 'That post no longer exists.';
            return false;
        }
        if (!preg_match(self::UUID_PATTERN, $userId)) {
            self::$errors['form'] = 'Log in to delete posts.';
            return false;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('delete from posts where id = ? and user_id = ? returning id');
        $stmt->execute([$id, $userId]);
        if ($stmt->fetchColumn() !== false) {
            return true;
        }

        $exists = $pdo->prepare('select 1 from posts where id = ? limit 1');
        $exists->execute([$id]);
        self::$errors['form'] = $exists->fetchColumn() !== false
            ? 'You can only delete your own posts.'
            : 'That post no longer exists.';

        return false;
    }

    /**
     * Newest first, paginated. $filter is one of: everyone, following, projects.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function feed(?string $viewerId, int $page = 1, int $perPage = 20, string $filter = 'everyone', ?string $tag = null): array
    {
        return self::feedPage($viewerId, $page, $perPage, $filter, $tag)['posts'];
    }

    /**
     * One page of feed posts, newest first, with author, reactions, and latest comment.
     *
     * @return array{posts: array<int, array<string, mixed>>, has_more: bool}
     */
    public static function feedPage(
        ?string $viewerId,
        int $page = 1,
        int $perPage = 20,
        string $filter = 'everyone',
        ?string $tag = null
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(50, $perPage));
        $filter = in_array($filter, ['everyone', 'following', 'projects'], true) ? $filter : 'everyone';
        $tag = $tag !== null ? trim($tag) : null;
        if ($tag === '') {
            $tag = null;
        }

        if ($filter === 'following' && $viewerId === null) {
            return ['posts' => [], 'has_more' => false];
        }

        $viewerKey = $viewerId ?? self::NO_VIEWER_ID;
        $conditions = [];
        $params = [$viewerKey, $viewerKey];

        if ($tag !== null) {
            $conditions[] = 'p.tags @> array[?]::text[]';
            $params[] = $tag;
        } elseif ($filter === 'projects') {
            $conditions[] = "p.kind = 'project'";
        } elseif ($filter === 'following') {
            $conditions[] = '(p.user_id = ? or exists (select 1 from follows f2 where f2.follower_id = ? and f2.followee_id = p.user_id))';
            $params[] = (string) $viewerId;
            $params[] = (string) $viewerId;
        }

        $where = $conditions === [] ? '' : 'where ' . implode(' and ', $conditions);

        $sql = <<<SQL
select
    p.id,
    p.kind,
    p.body,
    p.code,
    p.language,
    p.title,
    p.description,
    array_to_json(p.tags) as tags_json,
    p.link,
    p.created_at,
    u.id as author_id,
    u.username as author_username,
    u.avatar_url as author_avatar_url,
    coalesce(cm.comment_count, 0) as comment_count,
    lc.body as latest_comment_body,
    lc.created_at as latest_comment_created_at,
    lc.username as latest_comment_username,
    coalesce(rc.reaction_counts, '{}'::jsonb) as reaction_counts,
    vr.emoji as viewer_reaction,
    case when exists (
        select 1 from follows vf
        where vf.follower_id = ? and vf.followee_id = p.user_id
    ) then 1 else 0 end as following
from posts p
join users u on u.id = p.user_id
left join lateral (
    select count(*)::int as comment_count
    from comments c
    where c.post_id = p.id
) cm on true
left join lateral (
    select c.body, c.created_at, cu.username
    from comments c
    join users cu on cu.id = c.user_id
    where c.post_id = p.id
    order by c.created_at desc, c.id desc
    limit 1
) lc on true
left join lateral (
    select jsonb_object_agg(r.emoji, r.cnt) as reaction_counts
    from (
        select emoji, count(*)::int as cnt
        from reactions
        where post_id = p.id
        group by emoji
    ) r
) rc on true
left join reactions vr on vr.post_id = p.id and vr.user_id = ?
{$where}
order by p.created_at desc, p.id desc
limit ? offset ?
SQL;

        $stmt = Database::connection()->prepare($sql);
        $position = 1;
        foreach ($params as $param) {
            $stmt->bindValue($position++, (string) $param, PDO::PARAM_STR);
        }
        $stmt->bindValue($position++, $perPage + 1, PDO::PARAM_INT);
        $stmt->bindValue($position, ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        $hasMore = count($rows) > $perPage;
        if ($hasMore) {
            array_pop($rows);
        }

        $posts = [];
        foreach ($rows as $row) {
            $posts[] = self::hydrateFeedRow($row);
        }

        return ['posts' => $posts, 'has_more' => $hasMore];
    }

    /** @return array<string, int> Tag name => number of project posts using it. */
    public static function popularTags(int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = Database::connection()->prepare(
            "select t.tag, count(*)::int as post_count
             from posts p
             cross join lateral unnest(p.tags) as t(tag)
             where p.kind = 'project' and t.tag is not null and t.tag <> ''
             group by t.tag
             order by post_count desc, t.tag asc
             limit ?"
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();

        $tags = [];
        foreach ($stmt->fetchAll() as $row) {
            $tags[(string) $row['tag']] = (int) $row['post_count'];
        }

        return $tags;
    }

    /** @param array<string, mixed> $row */
    private static function hydrateFeedRow(array $row): array
    {
        $tags = [];
        $decodedTags = json_decode((string) ($row['tags_json'] ?? '[]'), true);
        if (is_array($decodedTags)) {
            foreach ($decodedTags as $tag) {
                if (is_string($tag) && $tag !== '') {
                    $tags[] = $tag;
                }
            }
        }

        $reactionCounts = [];
        foreach (Reaction::EMOJI as $emoji) {
            $reactionCounts[$emoji] = 0;
        }
        $decodedReactions = json_decode((string) ($row['reaction_counts'] ?? '{}'), true);
        if (is_array($decodedReactions)) {
            foreach (Reaction::EMOJI as $emoji) {
                $reactionCounts[$emoji] = (int) ($decodedReactions[$emoji] ?? 0);
            }
        }

        $latestComment = null;
        if (($row['latest_comment_username'] ?? null) !== null) {
            $latestComment = [
                'username' => (string) $row['latest_comment_username'],
                'body' => (string) ($row['latest_comment_body'] ?? ''),
                'created_at' => (string) ($row['latest_comment_created_at'] ?? ''),
            ];
        }

        $viewerReaction = $row['viewer_reaction'] ?? null;
        $kind = ($row['kind'] ?? '') === 'project' ? 'project' : 'code';
        $code = ($row['code'] ?? null) !== null ? (string) $row['code'] : null;

        return [
            'id' => (string) $row['id'],
            'kind' => $kind,
            'is_text' => $kind === 'code' && ($code === null || trim($code) === ''),
            'body' => (string) ($row['body'] ?? ''),
            'code' => $code,
            'language' => ($row['language'] ?? null) !== null ? (string) $row['language'] : null,
            'title' => ($row['title'] ?? null) !== null ? (string) $row['title'] : null,
            'description' => ($row['description'] ?? null) !== null ? (string) $row['description'] : null,
            'tags' => $tags,
            'link' => ($row['link'] ?? null) !== null ? (string) $row['link'] : null,
            'created_at' => (string) $row['created_at'],
            'author' => [
                'id' => (string) $row['author_id'],
                'username' => (string) $row['author_username'],
                'avatar_url' => ($row['author_avatar_url'] ?? null) !== null ? (string) $row['author_avatar_url'] : null,
            ],
            'following' => (int) ($row['following'] ?? 0) === 1,
            'reaction_counts' => $reactionCounts,
            'viewer_reaction' => is_string($viewerReaction) && in_array($viewerReaction, Reaction::EMOJI, true)
                ? $viewerReaction
                : null,
            'comment_count' => (int) ($row['comment_count'] ?? 0),
            'latest_comment' => $latestComment,
        ];
    }
}
