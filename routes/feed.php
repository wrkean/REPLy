<?php

declare(strict_types=1);

use Reply\Auth;
use Reply\Router;
use Reply\View;

/** @var Router $router */

// Feed preview route. Replace the sample-data block with real Post/Follow
// queries during backend integration; the view contract can stay the same.
$router->get('/', static function (): void {
    $viewerRow = Auth::user();
    $viewer = null;
    if ($viewerRow !== null) {
        $viewer = [
            'username' => (string) $viewerRow['username'],
            'avatar_url' => isset($viewerRow['avatar_url']) ? (string) $viewerRow['avatar_url'] : null,
        ];
    }

    $preview = require dirname(__DIR__) . '/views/feed/_preview-data.php';
    $posts = is_array($preview['posts'] ?? null) ? $preview['posts'] : [];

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

    // Tag counts come from the full preview set so the sidebar stays stable
    // while a tag filter is applied.
    $popularTags = [];
    foreach ($posts as $previewPost) {
        foreach (($previewPost['tags'] ?? []) as $tag) {
            if (!is_string($tag) || $tag === '') {
                continue;
            }
            $popularTags[$tag] = ($popularTags[$tag] ?? 0) + 1;
        }
    }
    arsort($popularTags);

    // Personalise the own-post sample for the logged-in viewer and clear
    // reaction highlights for guests.
    foreach ($posts as &$previewPost) {
        $isOwnSample = !empty($previewPost['own']);
        if ($isOwnSample && $viewer !== null) {
            $previewPost['author'] = $viewer;
        }
        $previewPost['is_own'] = $isOwnSample && $viewer !== null;

        if ($viewer === null) {
            $previewPost['viewer_reaction'] = null;
        }
    }
    unset($previewPost);

    $showFollowingPrompt = false;

    if ($activeTag !== '') {
        $posts = array_values(array_filter($posts, static function (array $previewPost) use ($activeTag): bool {
            $postTags = is_array($previewPost['tags'] ?? null) ? $previewPost['tags'] : [];

            return in_array($activeTag, $postTags, true);
        }));
    } elseif ($activeTab === 'projects') {
        $posts = array_values(array_filter(
            $posts,
            static fn(array $previewPost): bool => ($previewPost['kind'] ?? '') === 'project'
        ));
    } elseif ($activeTab === 'following') {
        if ($viewer === null) {
            $showFollowingPrompt = true;
            $posts = [];
        } else {
            $posts = array_values(array_filter(
                $posts,
                static fn(array $previewPost): bool => !empty($previewPost['following'])
            ));
        }
    }

    $activeNav = $activeTag !== '' || $activeTab === 'projects'
        ? 'projects'
        : ($activeTab === 'following' ? 'following' : 'feed');

    $hasOwnPost = false;
    foreach ($posts as $previewPost) {
        if (!empty($previewPost['is_own'])) {
            $hasOwnPost = true;
            break;
        }
    }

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
    ]);
});
