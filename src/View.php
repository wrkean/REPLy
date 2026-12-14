<?php

declare(strict_types=1);

namespace Reply;

use InvalidArgumentException;
use Throwable;

/**
 * Renders a view inside views/layout.php. Member 1 owns this file.
 */
final class View
{
    /**
     * Every key of $data becomes a variable in the template. 'title' sets the page title.
     *
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], int $status = 200): void
    {
        $views = dirname(__DIR__) . '/views';
        $file = $views . '/' . $template . '.php';
        if (!preg_match('#^[a-z0-9_/-]+$#Di', $template) || !is_file($file)) {
            throw new InvalidArgumentException('View not found: ' . $template);
        }

        $title = (string) ($data['title'] ?? 'REPLy');
        $content = self::capture($file, $data);

        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: text/html; charset=utf-8');
        }
        require $views . '/layout.php';
    }

    /** @param array<string, mixed> $data */
    private static function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } catch (Throwable $e) {
            ob_end_clean(); // do not leak half a page when a template fails
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
