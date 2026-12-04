<?php
declare(strict_types=1);

namespace Chronos\Controllers;

use Chronos\Core\Response;
use Chronos\Core\Session;
use Chronos\Repositories\ContributionRepository;

/** Agora des bâtisseurs : engagements publics, publiés seulement après modération. */
final class BuildersController extends Controller
{
    private const FIELDS = [
        'pseudonym' => [1, 40, 'Indiquez un prénom ou un pseudonyme (40 caractères au plus).'],
        'location' => [1, 60, 'Indiquez une ville ou une région (60 caractères au plus).'],
        'dream' => [10, 400, 'Décrivez votre rêve pour 2046 en 10 à 400 caractères.'],
        'action' => [5, 240, 'Décrivez votre action en 5 à 240 caractères.'],
    ];

    public function show(): Response
    {
        $repository = new ContributionRepository($this->app->db);
        $visitor = $this->visitor();
        return $this->page('builders', 'Les bâtisseurs de demain', [
            'contributions' => $visitor->isOffline() ? [] : $repository->published(),
            'pending' => $visitor->exists() && !$visitor->isOffline() ? $repository->pendingForVisitor($visitor->ensureId()) : 0,
            'old' => Session::pull('builder_old', []),
            'errors' => Session::pull('builder_errors', []),
        ]);
    }

    public function submit(): Response
    {
        // Piège à robots : champ invisible pour les humains, ignoré silencieusement s'il est rempli.
        if ($this->request->input('website') !== '') {
            $this->notice('Merci ! Votre engagement est en attente de modération.');
            return $this->back('/batisseurs');
        }
        $this->throttle('contribution');
        $data = [];
        $errors = [];
        foreach (self::FIELDS as $name => [$min, $max, $message]) {
            $value = trim(preg_replace('/\s+/u', ' ', $this->request->input($name)) ?? '');
            $data[$name] = $value;
            $length = mb_strlen($value);
            if ($length < $min || $length > $max) {
                $errors[$name] = $message;
            }
        }
        if ($this->request->input('consent') !== 'oui') {
            $errors['consent'] = 'Confirmez que ce texte peut être publié après modération.';
        }
        if ($errors) {
            Session::flash('builder_errors', $errors);
            Session::flash('builder_old', $data);
            $this->notice('Votre engagement n’a pas été envoyé : corrigez les champs signalés.', 'warning');
            return $this->back('/batisseurs', 'contribuer');
        }
        (new ContributionRepository($this->app->db))->create($this->visitor()->ensureId(), $data);
        $this->notice('Merci ! Votre engagement est en attente de modération avant toute publication.');
        return $this->back('/batisseurs', 'contribuer');
    }
}
