<?php
declare(strict_types=1);

namespace Chronos\Core;

/**
 * Démarrage sécurisé de la session et messages « flash » (affichés une seule fois après redirection).
 */
final class Session
{
    private static ?DatabaseSessionHandler $handler = null;

    public static function start(Database $database, Request $request): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $lifetime = (int) Config::get('session.lifetime', 7200);
        self::$handler = new DatabaseSessionHandler($database, $lifetime);
        session_set_save_handler(self::$handler, true);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', (string) $lifetime);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '200');
        ini_set('session.lazy_write', '1');
        ini_set('session.cache_limiter', '');

        session_name((string) Config::get('session.name', 'chronos_sid'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $request->isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    public static function storageAvailable(): bool
    {
        return self::$handler === null || self::$handler->isAvailable();
    }

    /** Nouvel identifiant après un changement de privilège (connexion, réinitialisation) : anti-fixation. */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
    }

    /** Lit et consomme un message flash. */
    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        if (empty($_SESSION['_flash'])) {
            unset($_SESSION['_flash']);
        }
        return $value;
    }
}
