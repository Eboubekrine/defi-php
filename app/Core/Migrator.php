<?php
declare(strict_types=1);

namespace Chronos\Core;

use RuntimeException;

/**
 * Migrations SQL versionnées, appliquées dans l'ordre alphabétique, chacune dans sa transaction.
 * Exécuté au déploiement (`php bin/migrate.php`), jamais pendant une requête de visiteur.
 * Un verrou consultatif PostgreSQL empêche deux instances de migrer en même temps.
 */
final class Migrator
{
    private const LOCK_KEY = 2046_0001;

    public function __construct(private readonly Database $database, private readonly string $directory)
    {
    }

    /** @return list<string> versions appliquées pendant cet appel */
    public function migrate(): array
    {
        $db = $this->database;
        $db->run('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(64) PRIMARY KEY, applied_at TIMESTAMPTZ NOT NULL DEFAULT now())');
        $db->run('SELECT pg_advisory_lock(:key)', ['key' => self::LOCK_KEY]);
        try {
            $applied = array_column($db->fetchAll('SELECT version FROM schema_migrations'), 'version');
            $files = glob($this->directory . '/*.sql') ?: [];
            sort($files, SORT_STRING);
            $executed = [];
            foreach ($files as $file) {
                $version = basename($file, '.sql');
                if (in_array($version, $applied, true)) {
                    continue;
                }
                $sql = file_get_contents($file);
                if ($sql === false || trim($sql) === '') {
                    throw new RuntimeException('Migration unreadable: ' . $version);
                }
                $db->transaction(static function (Database $db) use ($sql, $version): void {
                    $db->pdo()->exec($sql);
                    $db->run('INSERT INTO schema_migrations (version) VALUES (:version)', ['version' => $version]);
                });
                $executed[] = $version;
            }
            return $executed;
        } finally {
            $db->run('SELECT pg_advisory_unlock(:key)', ['key' => self::LOCK_KEY]);
        }
    }

    /** @return list<string> migrations présentes sur disque mais pas encore appliquées */
    public function pending(): array
    {
        $applied = array_column($this->database->fetchAll('SELECT version FROM schema_migrations'), 'version');
        $files = array_map(static fn (string $f): string => basename($f, '.sql'), glob($this->directory . '/*.sql') ?: []);
        sort($files, SORT_STRING);
        return array_values(array_diff($files, $applied));
    }
}
