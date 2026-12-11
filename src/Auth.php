<?php

declare(strict_types=1);

namespace Reply;

/**
 * Sessions, register/login/logout, and the current user.
 * Member 1 owns this file.
 */
final class Auth
{
    /** Current user row, or null when logged out. */
    public static function user(): ?array
    {
        // TODO: load the user row for $_SESSION['user_id'] from the users table.
        return null;
    }

    public static function id(): ?string
    {
        return self::user()['id'] ?? null;
    }

    /** Redirect guests to /login, remembering where they were going. */
    public static function requireLogin(): void
    {
        if (self::user() === null) {
            $next = $_SERVER['REQUEST_URI'] ?? '/';
            header('Location: /login?next=' . rawurlencode($next));
            exit;
        }
    }

    /** Verify credentials and start the session. */
    public static function attempt(string $email, string $password): bool
    {
        // TODO: find by email, password_verify(), session_regenerate_id(true),
        // then store the user id in the session.
        return false;
    }

    /** Create an account. Returns the new user id, or null on failure. */
    public static function register(string $username, string $email, string $password): ?string
    {
        // TODO: validate, check uniqueness, password_hash(), insert.
        return null;
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
