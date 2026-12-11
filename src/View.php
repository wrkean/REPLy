<?php

declare(strict_types=1);

namespace Reply;

/**
 * Renders a view inside views/layout.php. Member 1 owns this file.
 */
final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $template, array $data = []): void
    {
        $views = dirname(__DIR__) . '/views';
        extract($data, EXTR_SKIP);

        ob_start();
        require $views . '/' . $template . '.php';
        $content = (string) ob_get_clean();

        require $views . '/layout.php';
    }
}
