<?php

declare(strict_types=1);

namespace Reply;

/**
 * CSRF tokens: one per session, compared with hash_equals().
 * Member 1 owns this file.
 */
final class Csrf
{
    public const FIELD = '_csrf';

    /** One unguessable token per session. */
    public static function token(): string
    {
        if (!isset($_SESSION['_csrf']) || !is_string($_SESSION['_csrf']) || $_SESSION['_csrf'] === '') {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf'];
    }

    /** Hidden input for forms (the global csrf_field() calls this). */
    public static function field(): string
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . e(self::token()) . '">';
    }

    /** Call after login so a token seen before login is useless afterwards. */
    public static function rotate(): void
    {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    /** Accepts the form field or the X-CSRF-Token header. Ends the request with a 419 page on failure. */
    public static function verify(): void
    {
        $sent = $_POST[self::FIELD] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $expected = $_SESSION['_csrf'] ?? '';

        if (!is_string($sent) || !is_string($expected) || $expected === '' || !hash_equals($expected, $sent)) {
            abort(419);
        }
    }
}
