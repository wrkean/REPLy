<?php

declare(strict_types=1);

namespace Reply;

use PDO;
use RuntimeException;

/**
 * Single PDO connection to Supabase Postgres, configured from DATABASE_URL
 * (see .env.example). Self-contained: loads .env on first use.
 */
final class Database
{
    private static ?PDO $connection = null;
    private static bool $envLoaded = false;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $url = self::env('DATABASE_URL');
        if ($url === null || $url === '') {
            throw new RuntimeException('DATABASE_URL is not set. Copy .env.example to .env and fill it in.');
        }

        $parts = parse_url($url);
        if ($parts === false || !isset($parts['host'])) {
            throw new RuntimeException('DATABASE_URL is not a valid URL.');
        }

        $host = $parts['host'];

        // Only APP_ENV=production may touch a remote database. Anything else
        // (local, testing, ...) must point DATABASE_URL at local Postgres.
        $appEnv = self::env('APP_ENV') ?? 'production';
        $isLocalHost = in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true);

        if ($appEnv !== 'production' && !$isLocalHost) {
            throw new RuntimeException(sprintf(
                'APP_ENV=%s refuses a remote DATABASE_URL (host: %s). Use local Postgres, or set APP_ENV=production to intentionally use Supabase.',
                $appEnv,
                $host
            ));
        }

        $port = $parts['port'] ?? 5432;
        $name = ltrim($parts['path'] ?? '/postgres', '/') ?: 'postgres';
        $user = urldecode($parts['user'] ?? 'postgres');
        $password = urldecode($parts['pass'] ?? '');

        parse_str($parts['query'] ?? '', $query);
        // Supabase requires SSL; a local Postgres usually doesn't have it.
        $sslmode = $query['sslmode'] ?? ($isLocalHost ? 'prefer' : 'require');

        $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=%s', $host, $port, $name, $sslmode);

        self::$connection = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return self::$connection;
    }

    private static function env(string $key): ?string
    {
        self::loadEnv();

        return $_ENV[$key] ?? $_SERVER[$key] ?? (getenv($key) !== false ? getenv($key) : null);
    }

    /** Minimal .env loader (KEY=VALUE, # comments, optional quotes). */
    private static function loadEnv(): void
    {
        if (self::$envLoaded) {
            return;
        }
        self::$envLoaded = true;

        $file = dirname(__DIR__) . '/.env';
        if (!is_file($file)) {
            return;
        }

        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[0] === substr($value, -1)) {
                $value = substr($value, 1, -1);
            }
            $_ENV[$key] ??= $value;
            $_SERVER[$key] ??= $value;
        }
    }
}
