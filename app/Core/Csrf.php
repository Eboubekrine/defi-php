<?php
declare(strict_types=1);

namespace Chronos\Core;

/**
 * Protection CSRF : jeton aléatoire de 256 bits lié à la session (comparaison en temps constant),
 * doublé d'une vérification de l'origine (Origin / Referer) lorsque le navigateur la fournit.
 */
final class Csrf
{
    public static function token(): string
    {
        $ttl = (int) Config::get('security.csrf_ttl_seconds', 7200);
        $issued = (int) ($_SESSION['_csrf_at'] ?? 0);
        if (!isset($_SESSION['_csrf']) || !is_string($_SESSION['_csrf']) || time() - $issued > $ttl) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
            $_SESSION['_csrf_at'] = time();
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function valid(Request $request): bool
    {
        $ttl = (int) Config::get('security.csrf_ttl_seconds', 7200);
        $stored = $_SESSION['_csrf'] ?? null;
        $issued = (int) ($_SESSION['_csrf_at'] ?? 0);
        $given = $request->input('_csrf');
        if (!is_string($stored) || $given === '' || time() - $issued > $ttl || !hash_equals($stored, $given)) {
            return false;
        }
        return self::sameOrigin($request);
    }

    /** Refuse une requête dont l'en-tête Origin (ou à défaut Referer) désigne un autre hôte. */
    public static function sameOrigin(Request $request): bool
    {
        $source = $request->header('Origin') ?: $request->header('Referer');
        if ($source === '' || $source === 'null') {
            return $source === '';
        }
        $host = parse_url($source, PHP_URL_HOST);
        $port = parse_url($source, PHP_URL_PORT);
        if (!is_string($host)) {
            return false;
        }
        $origin = strtolower($host . ($port ? ':' . $port : ''));
        $expected = $request->host();
        $expectedHost = explode(':', $expected)[0];
        return $origin === $expected || ($port === null && strtolower($host) === $expectedHost);
    }
}
