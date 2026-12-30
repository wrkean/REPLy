<?php

/**
 * @var string $activeNav One of: feed, following, projects.
 */
$navItems = [
    'feed' => ['label' => 'Feed', 'href' => '/'],
    'following' => ['label' => 'Following', 'href' => '/?tab=following'],
    'projects' => ['label' => 'Projects', 'href' => '/?tab=projects'],
];
?>
<aside class="col-12 col-lg-2 feed-sidebar-left">
    <nav class="feed-nav" aria-label="Feed sections">
        <span class="feed-nav-label d-none d-lg-block">Explore</span>

        <a class="feed-nav-link<?= $activeNav === 'feed' ? ' is-active' : '' ?>" href="<?= e($navItems['feed']['href']) ?>"<?= $activeNav === 'feed' ? ' aria-current="page"' : '' ?>>
            <svg class="feed-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M3 11.5 12 4l9 7.5"/>
                <path d="M5.5 10.5V20h13v-9.5"/>
                <path d="M10 20v-5h4v5"/>
            </svg>
            <span><?= e($navItems['feed']['label']) ?></span>
        </a>

        <a class="feed-nav-link<?= $activeNav === 'following' ? ' is-active' : '' ?>" href="<?= e($navItems['following']['href']) ?>"<?= $activeNav === 'following' ? ' aria-current="page"' : '' ?>>
            <svg class="feed-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <circle cx="9" cy="8" r="3"/>
                <path d="M3.5 20c.4-3.2 2.4-5 5.5-5s5.1 1.8 5.5 5"/>
                <path d="M16 5.5a3 3 0 0 1 0 5.8"/>
                <path d="M17.5 15.2c1.7.6 2.7 2.1 3 4.3"/>
            </svg>
            <span><?= e($navItems['following']['label']) ?></span>
        </a>

        <a class="feed-nav-link<?= $activeNav === 'projects' ? ' is-active' : '' ?>" href="<?= e($navItems['projects']['href']) ?>"<?= $activeNav === 'projects' ? ' aria-current="page"' : '' ?>>
            <svg class="feed-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <path d="M3.5 7.5a2 2 0 0 1 2-2h4l2 2h7a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2z"/>
            </svg>
            <span><?= e($navItems['projects']['label']) ?></span>
        </a>

        <span class="feed-nav-label d-none d-lg-block mt-3">Tools</span>

        <a class="feed-nav-link" href="/runner">
            <svg class="feed-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                <rect x="3.5" y="4.5" width="17" height="15" rx="2"/>
                <path d="m7.5 9 3 3-3 3"/>
                <path d="M13 15h3.5"/>
            </svg>
            <span>Runner</span>
        </a>
    </nav>
</aside>
