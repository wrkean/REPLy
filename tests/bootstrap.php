<?php

declare(strict_types=1);

/**
 * Test bootstrap. The test suite must run against a local Postgres, never
 * against Supabase (production data lives there).
 *
 * One-time setup:
 *   createdb reply_test
 *   psql reply_test -f sql/schema.sql
 *
 * Then set TEST_DATABASE_URL in .env, e.g.:
 *   TEST_DATABASE_URL=postgresql://localhost/reply_test
 */

require dirname(__DIR__) . '/src/bootstrap.php';

/**
 * Returns the test database URL, or exits if it points somewhere dangerous.
 */
function test_database_url(): string
{
    $url = env('TEST_DATABASE_URL');

    if ($url === null || $url === '') {
        fwrite(STDERR, "TEST_DATABASE_URL is not set. Example: postgresql://localhost/reply_test\n");
        exit(1);
    }

    $host = parse_url($url, PHP_URL_HOST) ?: '';

    $isRemote = str_contains($host, 'supabase.co')
        || str_contains($host, 'supabase.com')
        || $url === env('DATABASE_URL');

    if ($isRemote) {
        fwrite(STDERR, "Refusing to run tests against a remote/production database ({$host}). Use local Postgres.\n");
        exit(1);
    }

    return $url;
}

/**
 * PDO connection to the local test database. Reuses src/Database.php by
 * pointing DATABASE_URL at the validated test URL.
 */
function test_pdo(): PDO
{
    $_ENV['DATABASE_URL'] = test_database_url();

    return Reply\Database::connection();
}
