<?php

declare(strict_types=1);

use Reply\Auth;
use Reply\Comment;
use Reply\Follow;
use Reply\Post;
use Reply\Reaction;
use Reply\Router;
use Reply\View;

/** @var Router $router */

$defaultComposer = [
    'post_type' => 'text',
    'body' => '',
    'language' => 'javascript',
    'code' => '',
    'title' => '',
    'description' => '',
    'tags' => '',
    'link' => '',
    'errors' => [],
];

$renderFeed = static function (array $input) use ($defaultComposer): void {
    $viewerRow = is_array($input['viewerRow'] ?? null) ? $input['viewerRow'] : null;
    $viewer = null;
    $viewerId = null;
    if ($viewerRow !== null) {
        $viewerId = (string) $viewerRow['id'];
        $viewer = [
            'username' => (string) $viewerRow['username'],
            'avatar_url' => isset($viewerRow['avatar_url']) ? (string) $viewerRow['avatar_url'] : null,
        ];
    }

    $rawTab = $input['tab'] ?? 'everyone';
    $activeTab = is_string($rawTab) && in_array($rawTab, ['everyone', 'following', 'projects'], true)
        ? $rawTab
        : 'everyone';

    $activeTag = '';
    $rawTag = $input['tag'] ?? '';
    if (is_string($rawTag)) {
        $candidate = strtolower(ltrim(trim($rawTag), '#'));
        if (preg_match('/^[a-z0-9_-]{1,20}$/', $candidate) === 1) {
            $activeTag = $candidate;
        }
    }

    $rawPage = $input['page'] ?? '1';
    $page = 1;
    if (is_string($rawPage) && preg_match('/^[1-9][0-9]{0,5}$/', $rawPage) === 1) {
        $page = (int) $rawPage;
    }

    $composer = array_replace(
        $defaultComposer,
        is_array($input['composer'] ?? null) ? $input['composer'] : []
    );
    if (!is_array($composer['errors'])) {
        $composer['errors'] = [];
    }

    $commentForms = is_array($input['commentForms'] ?? null) ? $input['commentForms'] : [];
    $openComments = is_array($input['openComments'] ?? null) ? $input['openComments'] : [];

    $filter = $activeTag !== '' ? 'everyone' : $activeTab;
    $showFollowingPrompt = $activeTab === 'following' && $activeTag === '' && $viewer === null;

    $posts = [];
    $popularTags = [];
    $hasMore = false;
    $hasOwnPost = false;
    $loadError = false;

    try {
        if (!$showFollowingPrompt) {
            $result = Post::feedPage($viewerId, $page, 20, $filter, $activeTag !== '' ? $activeTag : null);
            $posts = $result['posts'];
            $hasMore = $result['has_more'];
        }

        $commentsByPost = $posts === []
            ? []
            : Comment::forPosts(array_map(
                static fn(array $post): string => (string) $post['id'],
                $posts
            ));

        $popularTags = Post::popularTags();

        $utc = new DateTimeZone('UTC');
        $formatTimestamp = static function (string $value) use ($utc): array {
            try {
                $date = (new DateTimeImmutable($value))->setTimezone($utc);
            } catch (Throwable) {
                return ['iso' => $value, 'label' => $value, 'title' => $value];
            }

            $diff = time() - $date->getTimestamp();
            if ($diff < 60) {
                $label = 'just now';
            } elseif ($diff < 3600) {
                $label = intdiv($diff, 60) . 'm ago';
            } elseif ($diff < 86400) {
                $label = intdiv($diff, 3600) . 'h ago';
            } elseif ($diff < 172800) {
                $label = 'Yesterday';
            } elseif ($diff < 604800) {
                $label = intdiv($diff, 86400) . 'd ago';
            } else {
                $label = $date->format('M j, Y');
            }

            return [
                'iso' => $date->format('c'),
                'label' => $label,
                'title' => $date->format('M j, Y \a\t H:i T'),
            ];
        };

        foreach ($posts as &$post) {
            $post['is_own'] = $viewerId !== null && $post['author']['id'] === $viewerId;
            if ($post['is_own']) {
                $hasOwnPost = true;
            }
            if ($viewer === null) {
                $post['viewer_reaction'] = null;
            }

            $created = $formatTimestamp((string) $post['created_at']);
            $post['created_at'] = $created['iso'];
            $post['time_label'] = $created['label'];
            $post['time_title'] = $created['title'];

            if (is_array($post['latest_comment'])) {
                $commentCreated = $formatTimestamp((string) $post['latest_comment']['created_at']);
                $post['latest_comment']['created_at'] = $commentCreated['iso'];
                $post['latest_comment']['time_label'] = $commentCreated['label'];
                $post['latest_comment']['time_title'] = $commentCreated['title'];
            }

            $postComments = $commentsByPost[$post['id']] ?? [];
            foreach ($postComments as &$comment) {
                $commentCreated = $formatTimestamp((string) $comment['created_at']);
                $comment['created_at'] = $commentCreated['iso'];
                $comment['time_label'] = $commentCreated['label'];
                $comment['time_title'] = $commentCreated['title'];
            }
            unset($comment);
            $post['comments'] = $postComments;

            $submittedComment = $commentForms[$post['id']] ?? null;
            $post['comment_form'] = is_array($submittedComment)
                ? [
                    'body' => is_string($submittedComment['body'] ?? null) ? $submittedComment['body'] : '',
                    'error' => is_string($submittedComment['error'] ?? null) ? $submittedComment['error'] : '',
                ]
                : ['body' => '', 'error' => ''];
            $post['comments_open'] = !empty($openComments[$post['id']]);
        }
        unset($post);
    } catch (Throwable $e) {
        error_log('Feed load failed: ' . $e);
        $posts = [];
        $popularTags = [];
        $hasMore = false;
        $hasOwnPost = false;
        $loadError = true;
    }

    $activeNav = $activeTag !== '' || $activeTab === 'projects'
        ? 'projects'
        : ($activeTab === 'following' ? 'following' : 'feed');

    $returnParams = [];
    if ($activeTag === '' && $activeTab !== 'everyone') {
        $returnParams['tab'] = $activeTab;
    }
    if ($activeTag !== '') {
        $returnParams['tag'] = $activeTag;
    }
    if ($page > 1) {
        $returnParams['page'] = $page;
    }
    $returnPath = $returnParams === [] ? '/' : '/?' . http_build_query($returnParams);

    $status = $loadError ? 500 : max(200, (int) ($input['status'] ?? 200));

    View::render('feed/index', [
        'title' => 'Feed',
        'viewer' => $viewer,
        'posts' => $posts,
        'popularTags' => $popularTags,
        'activeNav' => $activeNav,
        'activeTab' => $activeTag === '' ? $activeTab : null,
        'activeTag' => $activeTag,
        'showFollowingPrompt' => $showFollowingPrompt,
        'hasOwnPost' => $hasOwnPost,
        'loadError' => $loadError,
        'page' => $page,
        'hasMore' => $hasMore,
        'composer' => $composer,
        'returnPath' => $returnPath,
    ], $status);
};

// Feed route: posts, reactions, comments, and follows are read through Post.
$router->get('/', static function () use ($renderFeed): void {
    $renderFeed([
        'viewerRow' => Auth::user(),
        'tab' => $_GET['tab'] ?? 'everyone',
        'tag' => $_GET['tag'] ?? '',
        'page' => $_GET['page'] ?? '1',
    ]);
});

// Create a text, code-snippet, or project post. The Router verifies CSRF.
$router->post('/posts', static function () use ($renderFeed): void {
    $viewerRow = Auth::user();
    if ($viewerRow === null) {
        flash('error', 'Log in to share a post.');
        redirect('/login?next=%2F');
    }

    $postType = input('post_type');
    $body = input('body');
    $code = input('code');
    $language = input('language');
    $title = input('title');
    $description = input('description');
    $tagsInput = input('tags');
    $link = input('link');

    $composer = [
        'post_type' => in_array($postType, ['text', 'code', 'project'], true) ? $postType : 'text',
        'body' => $body,
        'language' => $language,
        'code' => $code,
        'title' => $title,
        'description' => $description,
        'tags' => $tagsInput,
        'link' => $link,
        'errors' => [],
    ];

    if (!in_array($postType, ['text', 'code', 'project'], true)) {
        $composer['errors']['post_type'] = 'Choose a text post, code snippet, or project.';
        $renderFeed([
            'viewerRow' => $viewerRow,
            'tab' => 'everyone',
            'tag' => '',
            'page' => '1',
            'composer' => $composer,
            'status' => 422,
        ]);
        return;
    }

    $userId = (string) $viewerRow['id'];

    try {
        if ($postType === 'project') {
            $tags = preg_split('/[\s,]+/', trim($tagsInput), -1, PREG_SPLIT_NO_EMPTY);
            $postId = Post::createProject($userId, $title, $description, $tags === false ? [] : $tags, $link);
        } elseif ($postType === 'text') {
            $postId = Post::createText($userId, $body);
        } else {
            $postId = Post::createCode($userId, $body, $code, $language);
        }
    } catch (Throwable $e) {
        error_log('Post creation failed: ' . $e);
        $composer['errors']['form'] = "We couldn't publish your post right now. Please try again.";
        $renderFeed([
            'viewerRow' => $viewerRow,
            'tab' => 'everyone',
            'tag' => '',
            'page' => '1',
            'composer' => $composer,
            'status' => 500,
        ]);
        return;
    }

    if ($postId === null) {
        $errors = Post::errors();
        $status = 422;
        if ($errors === []) {
            error_log('Post creation returned no id without a validation error.');
            $errors['form'] = "We couldn't publish your post right now. Please try again.";
            $status = 500;
        }
        $composer['errors'] = $errors;
        $renderFeed([
            'viewerRow' => $viewerRow,
            'tab' => 'everyone',
            'tag' => '',
            'page' => '1',
            'composer' => $composer,
            'status' => $status,
        ]);
        return;
    }

    flash('success', $postType === 'project' ? 'Your project is live.' : 'Your post is live.');
    redirect('/#post-' . rawurlencode($postId));
});

// Add a comment to a post. The Router verifies CSRF before this runs.
$router->post('/posts/{postId}/comments', static function (array $params) use ($renderFeed): void {
    $viewerRow = Auth::user();
    if ($viewerRow === null) {
        flash('error', 'Log in to comment.');
        redirect('/login?next=%2F');
    }

    $postId = (string) ($params['postId'] ?? '');
    if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $postId) !== 1) {
        abort(404);
    }

    $body = input('body');
    $returnTo = input('return_to');
    $returnPath = is_safe_path($returnTo) ? $returnTo : '/';
    $hashPos = strpos($returnPath, '#');
    if ($hashPos !== false) {
        $returnPath = substr($returnPath, 0, $hashPos);
    }
    if ($returnPath === '') {
        $returnPath = '/';
    }

    $renderWithCommentError = static function (string $message, int $status) use (
        $renderFeed,
        $viewerRow,
        $postId,
        $body,
        $returnPath
    ): void {
        $query = [];
        parse_str((string) parse_url($returnPath, PHP_URL_QUERY), $query);
        $renderFeed([
            'viewerRow' => $viewerRow,
            'tab' => $query['tab'] ?? 'everyone',
            'tag' => $query['tag'] ?? '',
            'page' => $query['page'] ?? '1',
            'commentForms' => [$postId => ['body' => $body, 'error' => $message]],
            'openComments' => [$postId => true],
            'status' => $status,
        ]);
    };

    try {
        $commentId = Comment::create($postId, (string) $viewerRow['id'], $body);
    } catch (Throwable $e) {
        error_log('Comment creation failed: ' . $e);
        $renderWithCommentError("We couldn't post your comment right now. Please try again.", 500);
        return;
    }

    if ($commentId === null) {
        $errors = Comment::errors();
        if (($errors['form'] ?? '') === 'That post no longer exists.') {
            abort(404);
        }

        $status = 422;
        $message = $errors['body'] ?? $errors['form'] ?? '';
        if ($message === '') {
            error_log('Comment creation returned no id without a validation error.');
            $message = "We couldn't post your comment right now. Please try again.";
            $status = 500;
        }
        $renderWithCommentError($message, $status);
        return;
    }

    flash('success', 'Comment posted.');
    redirect($returnPath . '#post-' . rawurlencode($postId) . '-comments');
});

// Toggle, add, or change a reaction on a post. The Router verifies CSRF.
$router->post('/posts/{postId}/reactions', static function (array $params): void {
    $viewerRow = Auth::user();
    if ($viewerRow === null) {
        flash('error', 'Log in to react to posts.');
        redirect('/login?next=%2F');
    }

    $postId = (string) ($params['postId'] ?? '');
    if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $postId) !== 1) {
        abort(404);
    }

    $returnTo = input('return_to');
    $returnPath = is_safe_path($returnTo) ? $returnTo : '/';
    $hashPos = strpos($returnPath, '#');
    if ($hashPos !== false) {
        $returnPath = substr($returnPath, 0, $hashPos);
    }
    if ($returnPath === '') {
        $returnPath = '/';
    }
    $target = $returnPath . '#post-' . rawurlencode($postId);

    try {
        Reaction::toggle($postId, (string) $viewerRow['id'], input('emoji'));
    } catch (Throwable $e) {
        error_log('Reaction update failed: ' . $e);
        flash('error', "We couldn't update your reaction right now. Please try again.");
        redirect($target);
    }

    $errors = Reaction::errors();
    if (($errors['form'] ?? '') === 'That post no longer exists.') {
        abort(404);
    }
    if ($errors !== []) {
        flash('error', (string) reset($errors));
    }

    redirect($target);
});

// Delete an own post. The Router verifies CSRF.
$router->post('/posts/{postId}/delete', static function (array $params): void {
    $viewerRow = Auth::user();
    if ($viewerRow === null) {
        flash('error', 'Log in to delete posts.');
        redirect('/login?next=%2F');
    }

    $postId = (string) ($params['postId'] ?? '');
    if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $postId) !== 1) {
        abort(404);
    }

    $returnTo = input('return_to');
    $returnPath = is_safe_path($returnTo) ? $returnTo : '/';
    $hashPos = strpos($returnPath, '#');
    if ($hashPos !== false) {
        $returnPath = substr($returnPath, 0, $hashPos);
    }
    if ($returnPath === '') {
        $returnPath = '/';
    }

    try {
        $deleted = Post::delete($postId, (string) $viewerRow['id']);
    } catch (Throwable $e) {
        error_log('Post deletion failed: ' . $e);
        flash('error', "We couldn't delete your post right now. Please try again.");
        redirect($returnPath);
    }

    if (!$deleted) {
        $errors = Post::errors();
        $message = (string) ($errors['form'] ?? '');
        if ($message === 'That post no longer exists.') {
            abort(404);
        }
        if ($message === 'You can only delete your own posts.') {
            abort(403);
        }
        if ($message === '') {
            error_log('Post deletion failed without a validation error.');
            $message = "We couldn't delete your post right now. Please try again.";
        }
        flash('error', $message);
        redirect($returnPath);
    }

    flash('success', 'Post deleted.');
    redirect($returnPath);
});

// Follow or unfollow another developer. The Router verifies CSRF.
$router->post('/users/{userId}/follow', static function (array $params): void {
    $viewerRow = Auth::user();
    if ($viewerRow === null) {
        flash('error', 'Log in to follow developers.');
        redirect('/login?next=%2F');
    }

    $targetId = (string) ($params['userId'] ?? '');
    if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $targetId) !== 1) {
        abort(404);
    }

    $returnTo = input('return_to');
    $returnPath = is_safe_path($returnTo) ? $returnTo : '/';
    $hashPos = strpos($returnPath, '#');
    if ($hashPos !== false) {
        $returnPath = substr($returnPath, 0, $hashPos);
    }
    if ($returnPath === '') {
        $returnPath = '/';
    }

    $viewerId = (string) $viewerRow['id'];
    if ($viewerId === $targetId) {
        flash('error', 'You cannot follow yourself.');
        redirect($returnPath);
    }

    $action = input('action');
    $shouldFollow = match ($action) {
        'follow' => true,
        'unfollow' => false,
        default => !Follow::isFollowing($viewerId, $targetId),
    };

    try {
        if ($shouldFollow) {
            Follow::follow($viewerId, $targetId);
        } else {
            Follow::unfollow($viewerId, $targetId);
        }
    } catch (Throwable $e) {
        error_log('Follow update failed: ' . $e);
        flash('error', "We couldn't update your follow list right now. Please try again.");
        redirect($returnPath);
    }

    $errors = Follow::errors();
    if (($errors['form'] ?? '') === 'That user does not exist.') {
        abort(404);
    }
    if ($errors !== []) {
        flash('error', (string) reset($errors));
    }

    redirect($returnPath);
});
