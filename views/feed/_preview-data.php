<?php

declare(strict_types=1);

/**
 * TEMPORARY PREVIEW DATA for the Phase 2 feed interface.
 *
 * These are sample posts used only to review the visual design. Nothing here
 * touches the database, and this file should be removed once the feed route
 * is wired to the real Post/Follow data layer.
 */
return [
    'posts' => [
        [
            'id' => 'preview-js-debounce',
            'kind' => 'code',
            'author' => ['username' => 'mira_codes', 'avatar_url' => null],
            'created_at' => '2026-12-31T09:12:00Z',
            'time_label' => '18m ago',
            'body' => 'A tiny debounce helper I reach for in every search box. It keeps keystrokes from firing a request on every character.',
            'code' => <<<'JS'
const debounce = (fn, wait = 250) => {
  let timer;

  return (...args) => {
    clearTimeout(timer);
    timer = setTimeout(() => fn(...args), wait);
  };
};

const search = debounce((query) => {
  console.log(`Searching for "${query}"...`);
}, 300);

search("pdo");
search("postgres");
JS,
            'language' => 'javascript',
            'following' => true,
            'reaction_counts' => ['👍' => 14, '🔥' => 6, '🐛' => 0, '💡' => 3],
            'viewer_reaction' => '🔥',
            'comment_count' => 3,
            'latest_comment' => [
                'username' => 'devon',
                'body' => 'The clearTimeout before setting a new timer is the part people forget. Nice compact example.',
                'time_label' => '6m ago',
            ],
        ],
        [
            'id' => 'preview-project-devboard',
            'kind' => 'project',
            'author' => ['username' => 'devon', 'avatar_url' => null],
            'created_at' => '2026-12-31T08:40:00Z',
            'time_label' => '50m ago',
            'title' => 'DevBoard - a tiny project tracker for side projects',
            'description' => "I built this to keep small side projects from getting lost in notes apps.\n\nIt uses PHP and Postgres on the back end, with a deliberately simple Bootstrap UI. Feedback on the board layout is welcome.",
            'tags' => ['php', 'postgres', 'bootstrap'],
            'link' => 'https://example.com/devboard',
            'following' => false,
            'reaction_counts' => ['👍' => 21, '🔥' => 4, '🐛' => 1, '💡' => 7],
            'viewer_reaction' => '💡',
            'comment_count' => 2,
            'latest_comment' => [
                'username' => 'linh_builds',
                'body' => 'The project card layout is clean. I would love to see how you handle archived projects.',
                'time_label' => '22m ago',
            ],
        ],
        [
            'id' => 'preview-python-top-words',
            'kind' => 'code',
            'author' => ['username' => 'linh_builds', 'avatar_url' => null],
            'created_at' => '2026-12-31T07:55:00Z',
            'time_label' => '1h ago',
            'body' => 'Counting the most common words in a sentence with Counter. Short, readable, and easy to extend with a stop-word list later.',
            'code' => <<<'PY'
from collections import Counter

def top_words(text, limit=3):
    words = text.lower().split()
    return Counter(words).most_common(limit)

sentence = "build learn share learn build repeat"
print(top_words(sentence))
PY,
            'language' => 'python',
            'following' => true,
            'reaction_counts' => ['👍' => 9, '🔥' => 2, '🐛' => 0, '💡' => 4],
            'viewer_reaction' => null,
            'comment_count' => 1,
            'latest_comment' => [
                'username' => 'mira_codes',
                'body' => 'Counter is such a handy standard-library tool.',
                'time_label' => '42m ago',
            ],
        ],
        [
            'id' => 'preview-own-php-languages',
            'kind' => 'code',
            'own' => true,
            'author' => ['username' => 'sample_you', 'avatar_url' => null],
            'created_at' => '2026-12-31T06:50:00Z',
            'time_label' => '2h ago',
            'body' => 'A small PHP warm-up: printing a numbered list with printf. I am using this to practise the four languages supported by REPLy.',
            'code' => <<<'PHP'
<?php
$languages = ['JavaScript', 'Python', 'C', 'PHP'];

foreach ($languages as $index => $language) {
    printf("%d. %s\n", $index + 1, $language);
}
PHP,
            'language' => 'php',
            'following' => true,
            'reaction_counts' => ['👍' => 5, '🔥' => 1, '🐛' => 0, '💡' => 2],
            'viewer_reaction' => '👍',
            'comment_count' => 0,
            'latest_comment' => null,
        ],
        [
            'id' => 'preview-project-query-lens',
            'kind' => 'project',
            'author' => ['username' => 'samir_dev', 'avatar_url' => null],
            'created_at' => '2026-12-31T05:35:00Z',
            'time_label' => '3h ago',
            'title' => 'Query Lens - paste a SQL query, get a plain-English explanation',
            'description' => "A weekend experiment that breaks a SQL query into clauses and explains what each part does. It is aimed at people who are comfortable with PHP but still finding their way around Postgres.\n\nThe parser is intentionally small, so it only covers SELECT statements for now.",
            'tags' => ['javascript', 'postgres', 'developer-tools'],
            'link' => 'https://example.com/query-lens',
            'following' => false,
            'reaction_counts' => ['👍' => 18, '🔥' => 9, '🐛' => 0, '💡' => 11],
            'viewer_reaction' => null,
            'comment_count' => 4,
            'latest_comment' => [
                'username' => 'devon',
                'body' => 'Explaining CTEs would be a great next step. The clause breakdown is already useful.',
                'time_label' => '1h ago',
            ],
        ],
        [
            'id' => 'preview-c-sum',
            'kind' => 'code',
            'author' => ['username' => 'ana_rocha', 'avatar_url' => null],
            'created_at' => '2026-12-30T21:15:00Z',
            'time_label' => 'Yesterday',
            'body' => 'A first C snippet for REPLy: a simple loop that sums the numbers from 1 to 10 and prints the result.',
            'code' => <<<'C'
#include <stdio.h>

int main(void) {
    int total = 0;

    for (int i = 1; i <= 10; i++) {
        total += i;
    }

    printf("Sum: %d\n", total);
    return 0;
}
C,
            'language' => 'c',
            'following' => true,
            'reaction_counts' => ['👍' => 7, '🔥' => 1, '🐛' => 0, '💡' => 1],
            'viewer_reaction' => null,
            'comment_count' => 0,
            'latest_comment' => null,
        ],
    ],
];
