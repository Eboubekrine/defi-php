<?php
declare(strict_types=1);

namespace Chronos\Controllers;

use Chronos\Core\Response;
use Chronos\Core\Session;
use Chronos\Repositories\MuseumRepository as Museum;

/** Passeport temporel : synthèse de la progression et effacement complet des données. */
final class PassportController extends Controller
{
    public const MISSIONS = [
        ['intro', 'Premier saut', '/musee'],
        ['timeline', 'Navigateur du flux', '/flux'],
        ['lab', 'Architecte des futurs', '/labo'],
        ['earth', 'Cartographe', '/terre'],
        ['humans', 'Gardien des visages', '/archives-humaines'],
        ['capsule', 'Messager', '/capsule'],
        ['nouakchott', 'Bâtisseur de Nouakchott', '/labo#nouakchott'],
    ];

    public function show(): Response
    {
        $bonus = array_values(array_filter(Museum::challenges(), static fn (array $c): bool => Museum::primaryChallenge($c['archiveId'])['id'] !== $c['id']));
        return $this->page('passport', 'Passeport temporel', [
            'missions' => self::MISSIONS,
            'labMissions' => Museum::lab()['missions'],
            'bonus' => $bonus,
        ]);
    }

    public function reset(): Response
    {
        $this->throttle('reset');
        $this->visitor()->forget();
        Session::regenerate();
        $_SESSION = [];
        $this->notice('Votre parcours a été effacé : aucune donnée n’est conservée.');
        return $this->back('/passeport');
    }
}
