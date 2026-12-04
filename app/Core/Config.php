<?php
declare(strict_types=1);

namespace Chronos\Core;

/** Accès en lecture à la configuration, par clé pointée : Config::get('database.url'). */
final class Config
{
    private static array $values = [];

    public static function set(array $values): void
    {
        self::$values = $values;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = self::$values;
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }
        return $value;
    }
}
