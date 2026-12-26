<?php
declare(strict_types=1);

namespace Pingr;

final class View
{
    /** Renders templates/$template.php inside templates/layout.php. */
    public static function show(string $template, string $title, array $vars = []): void
    {
        // The content is rendered first because it may set cookies (form tokens).
        $content = self::capture($template, $vars);
        echo self::capture('layout', [
            'title' => $title,
            'content' => $content,
            'me' => Auth::user(),
            'flash' => Auth::takeFlash(),
            'theme' => $vars['theme'] ?? null,
        ]);
    }

    /** Same, for a small piece of a page. */
    public static function partial(string $template, array $vars = []): string
    {
        return self::capture($template, $vars);
    }

    private static function capture(string $__template, array $__vars): string
    {
        extract($__vars, EXTR_SKIP);
        ob_start();
        try {
            require ROOT . '/templates/' . $__template . '.php';
            return (string) ob_get_contents();
        } finally {
            ob_end_clean();
        }
    }

    public static function redirect(string $path): void
    {
        header('Location: ' . $path, true, 303);
    }
}
