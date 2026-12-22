<?php

declare(strict_types=1);

namespace Reply;

use PDOException;

/**
 * Sessions, register/login/logout, and the current user.
 * Member 1 owns this file.
 */
final class Auth
{
    /**
     * A valid bcrypt hash checked when the email is unknown, so a failed login
     * takes roughly the same time whether or not the account exists.
     */
    private const DUMMY_HASH = '$2y$12$Tw5fHIEM62rAtm5RpcO1TONgaasjE6TrTgZPKcVdG3BJB8E5TguuS';

    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD';

    /** @var array<string, string> Validation errors from the last register() call. */
    private static array $errors = [];

    /** Current user row, or null when logged out. Never includes password_hash. */
    public static function user(): ?array
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!is_string($userId) || !preg_match(self::UUID_PATTERN, $userId)) {
            return null;
        }

        $stmt = Database::connection()->prepare(
            'select id, username, email, bio, avatar_url, created_at from users where id = ? limit 1'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if ($user === false) {
            unset($_SESSION['user_id']); // account no longer exists
            return null;
        }

        return $user;
    }

    public static function id(): ?string
    {
        $user = self::user();

        return $user === null ? null : (string) $user['id'];
    }

    /** Redirect guests to /login, remembering where they were going. */
    public static function requireLogin(): void
    {
        if (self::user() === null) {
            $next = $_SERVER['REQUEST_URI'] ?? '/';
            redirect('/login?next=' . rawurlencode(is_string($next) ? $next : '/'));
        }
    }

    /** Redirect logged-in users away from /login and /register. */
    public static function requireGuest(): void
    {
        if (self::user() !== null) {
            redirect('/');
        }
    }

    /** Verify credentials and start the session. */
    public static function attempt(string $email, string $password): bool
    {
        $email = strtolower(trim($email));

        if (
            $email === ''
            || strlen($email) > 254
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || $password === ''
            || str_contains($password, "\0")
        ) {
            password_verify('invalid', self::DUMMY_HASH); // keep timing similar for malformed input
            return false;
        }

        $stmt = Database::connection()->prepare(
            'select id, password_hash from users where lower(email) = ? limit 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user === false) {
            password_verify($password, self::DUMMY_HASH);
            return false;
        }

        $hash = (string) $user['password_hash'];
        if (!password_verify($password, $hash)) {
            return false;
        }

        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $update = Database::connection()->prepare('update users set password_hash = ? where id = ?');
            $update->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (string) $user['id'];
        Csrf::rotate();

        return true;
    }

    /**
     * Create an account. Returns the new user id, or null on failure.
     * Call errors() after a null result for field-specific messages.
     */
    public static function register(string $username, string $email, string $password): ?string
    {
        self::$errors = [];

        $username = trim($username);
        $email = strtolower(trim($email));

        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/D', $username)) {
            self::$errors['username'] = 'Username must be 3-30 characters using only letters, numbers, and underscores.';
        }

        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            self::$errors['email'] = 'Enter a valid email address.';
        }

        if (str_contains($password, "\0")) {
            self::$errors['password'] = 'Password contains an invalid character.';
        } elseif (mb_strlen($password, 'UTF-8') < 8) {
            self::$errors['password'] = 'Password must be at least 8 characters.';
        } elseif (strlen($password) > 72) {
            self::$errors['password'] = 'Password must be at most 72 characters.';
        }

        $pdo = Database::connection();

        if (!isset(self::$errors['username'])) {
            $stmt = $pdo->prepare('select 1 from users where lower(username) = ? limit 1');
            $stmt->execute([strtolower($username)]);
            if ($stmt->fetchColumn() !== false) {
                self::$errors['username'] = 'That username is already taken.';
            }
        }

        if (!isset(self::$errors['email'])) {
            $stmt = $pdo->prepare('select 1 from users where lower(email) = ? limit 1');
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() !== false) {
                self::$errors['email'] = 'An account with that email already exists.';
            }
        }

        if (self::$errors !== []) {
            return null;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare(
                'insert into users (username, email, password_hash) values (?, ?, ?) returning id'
            );
            $stmt->execute([$username, $email, $hash]);
            $id = $stmt->fetchColumn();

            return is_string($id) && $id !== '' ? $id : null;
        } catch (PDOException $e) {
            if (($e->errorInfo[0] ?? '') !== '23505') {
                throw $e;
            }

            // Two requests can pass the uniqueness checks at the same time; the
            // database unique indexes are the final authority.
            $message = strtolower($e->getMessage());
            if (str_contains($message, 'username')) {
                self::$errors['username'] = 'That username is already taken.';
            } elseif (str_contains($message, 'email')) {
                self::$errors['email'] = 'An account with that email already exists.';
            } else {
                self::$errors['form'] = 'That username or email is already in use.';
            }

            return null;
        }
    }

    /** @return array<string, string> */
    public static function errors(): array
    {
        return self::$errors;
    }

    public static function logout(): void
    {
        Session::destroy();
    }
}
