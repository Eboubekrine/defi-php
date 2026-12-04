<?php
declare(strict_types=1);

use Chronos\Controllers\AdminController;
use Chronos\Controllers\BuildersController;
use Chronos\Controllers\CapsuleController;
use Chronos\Controllers\EarthController;
use Chronos\Controllers\ExhibitionController;
use Chronos\Controllers\LabController;
use Chronos\Controllers\MuseumController;
use Chronos\Controllers\PassportController;
use Chronos\Controllers\SystemController;
use Chronos\Core\Router;

return static function (Router $r): void {
    // Parcours du musée
    $r->get('/', [MuseumController::class, 'intro']);
    $r->get('/musee', [MuseumController::class, 'hall']);
    $r->get('/salles/{slug}', [MuseumController::class, 'room']);
    $r->get('/flux', [MuseumController::class, 'timeline']);
    $r->get('/archives-humaines', [MuseumController::class, 'humans']);
    $r->get('/final', [MuseumController::class, 'epilogue']);
    $r->get('/catalogue', [MuseumController::class, 'catalogue']);
    $r->get('/nouakchott-2046', [MuseumController::class, 'nouakchott']);

    // Expositions et défis de restauration
    $r->get('/exposition/{id}', [ExhibitionController::class, 'show']);
    $r->post('/exposition/{id}/defi', [ExhibitionController::class, 'submit']);

    // Future Lab et mission Nouakchott
    $r->get('/labo', [LabController::class, 'show']);
    $r->post('/labo', [LabController::class, 'save']);
    $r->post('/labo/mission', [LabController::class, 'mission']);
    $r->post('/labo/nouakchott', [LabController::class, 'nouakchott']);

    // Terre 2046
    $r->get('/terre', [EarthController::class, 'show']);

    // Capsule, passeport, bâtisseurs
    $r->get('/capsule', [CapsuleController::class, 'show']);
    $r->post('/capsule', [CapsuleController::class, 'seal']);
    $r->post('/capsule/effacer', [CapsuleController::class, 'clear']);
    $r->get('/passeport', [PassportController::class, 'show']);
    $r->post('/passeport/reinitialiser', [PassportController::class, 'reset']);
    $r->get('/batisseurs', [BuildersController::class, 'show']);
    $r->post('/batisseurs', [BuildersController::class, 'submit']);

    // Modération (désactivée si ADMIN_PASSWORD_HASH est vide)
    $r->get('/administration', [AdminController::class, 'dashboard']);
    $r->post('/administration/connexion', [AdminController::class, 'login']);
    $r->post('/administration/deconnexion', [AdminController::class, 'logout']);
    $r->post('/administration/contributions/{id}', [AdminController::class, 'moderate']);

    // Système (sans session)
    $r->get('/sante', [SystemController::class, 'health']);
    $r->get('/robots.txt', [SystemController::class, 'robots']);
    $r->get('/sitemap.xml', [SystemController::class, 'sitemap']);
};
