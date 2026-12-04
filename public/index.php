<?php
declare(strict_types=1);

/*
 * Contrôleur frontal unique de CHRONOS 2046.
 * - Apache (Alwaysdata, Docker) : public/.htaccess y redirige toutes les adresses non statiques.
 * - Serveur intégré : php -S localhost:8000 -t public public/index.php
 */
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url((string) $_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($file !== __FILE__ && is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

require dirname(__DIR__) . '/app/autoload.php';

$app = Chronos\Core\Application::boot(dirname(__DIR__));
$request = Chronos\Core\Request::fromGlobals();
$app->handle($request)->send($request->isSecure());
