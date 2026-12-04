<?php
declare(strict_types=1);

namespace Chronos\Core;

use RuntimeException;
use Throwable;

/**
 * Moteur de gabarits PHP natif : chaque vue est un fichier de app/Views, rendu dans un tampon.
 * Les données sont échappées dans les gabarits avec e() ; aucune requête SQL dans les vues.
 */
final class View
{
    private static string $directory = '';
    private static array $shared = [];

    public static function setDirectory(string $directory): void
    {
        self::$directory = rtrim($directory, '/');
    }

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function shared(string $key, mixed $default = null): mixed
    {
        return self::$shared[$key] ?? $default;
    }

    /** Rend un gabarit (sans mise en page). */
    public static function render(string $template, array $data = []): string
    {
        $file = self::$directory . '/' . $template . '.php';
        if (!preg_match('#\A[a-z0-9/_-]+\z#', $template) || !is_file($file)) {
            throw new RuntimeException('View not found: ' . $template);
        }
        $level = ob_get_level();
        ob_start();
        try {
            (static function (string $__file, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__file;
            })($file, self::$shared + $data);
            return (string) ob_get_clean();
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }
    }

    /** Rend une page complète dans la mise en page commune. */
    public static function page(string $template, array $data = [], array $layout = []): string
    {
        $content = self::render('pages/' . $template, $data);
        return self::render('layout', $layout + ['content' => $content, 'title' => $data['title'] ?? 'CHRONOS 2046']);
    }
}
