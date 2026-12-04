<?php
declare(strict_types=1);

namespace Chronos\Core;

use Throwable;

/**
 * Journal structuré (une ligne JSON par événement) écrit sur stderr : Render et Docker le collectent.
 * Les messages ne contiennent jamais d'identifiants de connexion ni de données saisies par les visiteurs.
 */
final class Logger
{
    public static function error(string $message, array $context = []): void
    {
        self::write('error', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('warning', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('info', $message, $context);
    }

    public static function exception(Throwable $error, string $message = 'Unhandled exception'): void
    {
        $context = ['type' => $error::class, 'error' => self::redact($error->getMessage()), 'at' => basename($error->getFile()) . ':' . $error->getLine()];
        $previous = $error->getPrevious();
        if ($previous !== null) {
            $context['cause'] = $previous::class . ': ' . self::redact($previous->getMessage());
        }
        self::write('error', $message, $context);
    }

    /** Masque toute URL de connexion ou tout mot de passe qui apparaîtrait dans un message d'erreur. */
    public static function redact(string $text): string
    {
        $text = preg_replace('#postgres(?:ql)?://[^\s"\']+#i', 'postgresql://***', $text) ?? $text;
        return preg_replace('/(password|pwd)\s*=\s*[^\s;]+/i', '$1=***', $text) ?? $text;
    }

    private static function write(string $level, string $message, array $context): void
    {
        $line = json_encode(
            ['time' => gmdate('c'), 'level' => $level, 'message' => $message] + $context,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR
        );
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $line . PHP_EOL);
            return;
        }
        error_log((string) $line);
    }
}
