<?php
declare(strict_types=1);

namespace Chronos\Repositories;

use RuntimeException;

/**
 * Contenu éditorial du musée (salles, archives, récits, défis, Terre 2046, Nouakchott, Future Lab).
 *
 * Ce contenu fixe est versionné en JSON dans app/Data : il reste consultable même si PostgreSQL est
 * indisponible. La base ne stocke que la progression et les contributions des visiteurs.
 */
final class MuseumRepository
{
    private static ?array $museum = null;
    private static ?array $engine = null;

    public static function museum(): array
    {
        return self::$museum ??= self::load('museum.json');
    }

    public static function engine(): array
    {
        return self::$engine ??= self::load('engine.json');
    }

    /** @return list<array> */
    public static function rooms(): array
    {
        return self::museum()['rooms'];
    }

    /** @return list<array> */
    public static function archives(): array
    {
        return self::museum()['archives'];
    }

    public static function room(string $slug): ?array
    {
        foreach (self::rooms() as $room) {
            if ($room['slug'] === $slug) {
                return $room;
            }
        }
        return null;
    }

    public static function roomIndex(string $slug): int
    {
        $index = array_search($slug, array_column(self::rooms(), 'slug'), true);
        return $index === false ? 0 : (int) $index;
    }

    public static function archive(string $id): ?array
    {
        foreach (self::archives() as $archive) {
            if ($archive['id'] === $id) {
                return $archive;
            }
        }
        return null;
    }

    public static function archiveIndex(string $id): int
    {
        $index = array_search($id, array_column(self::archives(), 'id'), true);
        return $index === false ? 0 : (int) $index;
    }

    /** @return list<array> */
    public static function roomArchives(string $slug): array
    {
        return array_values(array_filter(self::archives(), static fn (array $a): bool => $a['room'] === $slug));
    }

    public static function roomAccent(string $slug): string
    {
        return self::room($slug)['accent'] ?? '#54E6E7';
    }

    /** @return list<array> */
    public static function archivesByYear(): array
    {
        $items = self::archives();
        usort($items, static fn (array $a, array $b): int => $a['year'] <=> $b['year']);
        return $items;
    }

    public static function humanStories(): array
    {
        return self::museum()['humanStories'];
    }

    public static function textStories(): array
    {
        return self::museum()['textStories'];
    }

    /* --------------------------- Défis --------------------------- */

    /** @return list<array> */
    public static function challenges(): array
    {
        return self::engine()['challenges'];
    }

    public static function challenge(string $id): ?array
    {
        foreach (self::challenges() as $challenge) {
            if ($challenge['id'] === $id) {
                return $challenge;
            }
        }
        return null;
    }

    /** @return list<array> défis d'une archive ; le premier est le défi principal (restauration). */
    public static function challengesForArchive(string $archiveId): array
    {
        return array_values(array_filter(self::challenges(), static fn (array $c): bool => $c['archiveId'] === $archiveId));
    }

    public static function primaryChallenge(string $archiveId): ?array
    {
        return self::challengesForArchive($archiveId)[0] ?? null;
    }

    /* ---------------------- Terre, Nouakchott, Lab ---------------------- */

    public static function earth(): array
    {
        return self::engine()['earth'];
    }

    public static function nouakchott(): array
    {
        return self::engine()['nouakchott'];
    }

    public static function lab(): array
    {
        return self::engine()['lab'];
    }

    private static function load(string $file): array
    {
        $path = dirname(__DIR__) . '/Data/' . $file;
        $raw = is_file($path) ? file_get_contents($path) : false;
        $data = $raw === false ? null : json_decode($raw, true);
        if (!is_array($data)) {
            throw new RuntimeException('Museum data unreadable: ' . $file);
        }
        return $data;
    }
}
