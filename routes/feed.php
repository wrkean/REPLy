<?php

declare(strict_types=1);

use Reply\Auth;
use Reply\Post;
use Reply\Router;
use Reply\View;

/** @var Router $router */

// Feed route: posts, reactions, comments, and follows are read through Post.
$router->get('/', static function (): void {
    $viewerRow = Auth::user();
    $viewer = null;
    $viewerId = null;
    if ($viewerRow !== null) {
        $viewerId = (string) $viewerRow['id'];
        $viewer = [
            'username' => (string) $viewerRow['username'],
            'avatar_url' => isset($viewerRow['avatar_url']) ? (string) $viewerRow['avatar_url'] : null,
        ];
    }

    $rawTab = $_GET['tab'] ?? 'everyone';
    $activeTab = is_string($rawTab) && in_array($rawTab, ['everyone', 'following', 'projects'], true)
        ? $rawTab
        : 'everyone';

    $rawTag = $_GET['tag'] ?? '';
    $activeTag = '';
    if (is_string($rawTag)) {
        $candidate = strtolower(ltrim(trim($rawTag), '#'));
        if (preg_match('/^[a-z0-9_-]{1,20}$/', $candidate) === 1) {
            $activeTag = $candidate;
        }
    }

    $rawPage = $_GET['page'] ?? '1';
    $page = 1;
    if (is_string($rawPage) && preg_match('/^[1-9][0-9]{0,5}$/', $rawPage) === 1) {
        $page = (int) $rawPage;
    }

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
    ], $loadError ? 500 : 200);
});
