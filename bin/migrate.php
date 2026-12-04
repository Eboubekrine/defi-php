<?php
declare(strict_types=1);

/*
 * Applique les migrations PostgreSQL puis synchronise le catalogue du musée.
 * Usage : php bin/migrate.php            (applique)
 *         php bin/migrate.php --status   (affiche les migrations en attente)
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/autoload.php';

use Chronos\Core\Application;
use Chronos\Core\Logger;
use Chronos\Core\Migrator;
use Chronos\Repositories\CatalogSync;

$app = Application::boot(dirname(__DIR__));
$migrator = new Migrator($app->db, dirname(__DIR__) . '/database/migrations');

try {
    if (in_array('--status', $argv, true)) {
        $pending = $migrator->pending();
        echo $pending ? "En attente : " . implode(', ', $pending) . PHP_EOL : "Base à jour." . PHP_EOL;
        exit(0);
    }
    $applied = $migrator->migrate();
    echo $applied ? 'Migrations appliquées : ' . implode(', ', $applied) . PHP_EOL : 'Aucune migration en attente.' . PHP_EOL;
    $synced = (new CatalogSync($app->db))->run();
    echo "Catalogue synchronisé : {$synced['rooms']} salles, {$synced['archives']} archives." . PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    Logger::exception($e, 'Migration failed');
    fwrite(STDERR, 'Échec de la migration : ' . Logger::redact($e->getMessage()) . PHP_EOL);
    exit(1);
}
