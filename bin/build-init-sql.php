<?php
declare(strict_types=1);

/*
 * Régénère database/init.sql : schéma + données initiales + catalogue, en un seul script
 * exécutable dans phpPgAdmin (Alwaysdata) ou psql. Idempotent pour le catalogue seulement :
 * à exécuter une seule fois sur une base vide (sinon utiliser bin/migrate.php).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/autoload.php';

use Chronos\Repositories\CatalogSync;

$root = dirname(__DIR__);
$files = glob($root . '/database/migrations/*.sql') ?: [];
sort($files, SORT_STRING);

$out = "-- CHRONOS 2046 — script d'initialisation PostgreSQL (généré par bin/build-init-sql.php).\n"
    . "-- À exécuter une seule fois sur une base vide. Les déploiements suivants utilisent : php bin/migrate.php\n\n"
    . "BEGIN;\n\n"
    . "CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(64) PRIMARY KEY, applied_at TIMESTAMPTZ NOT NULL DEFAULT now());\n\n";
foreach ($files as $file) {
    $version = basename($file, '.sql');
    $out .= "-- >>> {$version}\n" . trim((string) file_get_contents($file)) . "\n";
    $out .= "INSERT INTO schema_migrations (version) VALUES ('{$version}');\n\n";
}
$out .= CatalogSync::sql() . "\nCOMMIT;\n";

file_put_contents($root . '/database/init.sql', $out);
echo 'database/init.sql régénéré (' . count($files) . " migrations + catalogue)." . PHP_EOL;
