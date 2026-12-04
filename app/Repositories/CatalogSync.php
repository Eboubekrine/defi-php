<?php
declare(strict_types=1);

namespace Chronos\Repositories;

use Chronos\Core\Database;

/**
 * Recopie les salles et archives du contenu JSON dans les tables de référence
 * (clés étrangères de la progression). Idempotent ; exécuté au déploiement.
 */
final class CatalogSync
{
    public function __construct(private readonly Database $db)
    {
    }

    public function run(): array
    {
        return $this->db->transaction(static function (Database $db): array {
            foreach (MuseumRepository::rooms() as $i => $room) {
                $db->run(
                    'INSERT INTO museum_rooms (slug, name, position) VALUES (:slug, :name, :position)
                     ON CONFLICT (slug) DO UPDATE SET name = EXCLUDED.name, position = EXCLUDED.position',
                    ['slug' => $room['slug'], 'name' => $room['name'], 'position' => $i + 1]
                );
            }
            foreach (MuseumRepository::archives() as $archive) {
                $db->run(
                    'INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES (:id, :room, :title, :year, :status)
                     ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status',
                    ['id' => $archive['id'], 'room' => $archive['room'], 'title' => $archive['title'], 'year' => (int) $archive['year'], 'status' => $archive['status']]
                );
            }
            return ['rooms' => count(MuseumRepository::rooms()), 'archives' => count(MuseumRepository::archives())];
        });
    }

    /** Instructions SQL équivalentes, pour le script d'initialisation manuel. */
    public static function sql(): string
    {
        $q = static fn (string $v): string => "'" . str_replace("'", "''", $v) . "'";
        $lines = ["-- Catalogue de référence (généré depuis app/Data/museum.json)"];
        foreach (MuseumRepository::rooms() as $i => $room) {
            $lines[] = sprintf('INSERT INTO museum_rooms (slug, name, position) VALUES (%s, %s, %d) ON CONFLICT (slug) DO UPDATE SET name = EXCLUDED.name, position = EXCLUDED.position;', $q($room['slug']), $q($room['name']), $i + 1);
        }
        foreach (MuseumRepository::archives() as $a) {
            $lines[] = sprintf('INSERT INTO museum_archives (id, room_slug, title, year, status) VALUES (%s, %s, %s, %d, %s) ON CONFLICT (id) DO UPDATE SET room_slug = EXCLUDED.room_slug, title = EXCLUDED.title, year = EXCLUDED.year, status = EXCLUDED.status;', $q($a['id']), $q($a['room']), $q($a['title']), (int) $a['year'], $q($a['status']));
        }
        return implode("\n", $lines) . "\n";
    }
}
