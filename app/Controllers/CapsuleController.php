<?php
declare(strict_types=1);

namespace Chronos\Controllers;

use Chronos\Core\Response;
use Chronos\Core\Session;

/** Capsule temporelle privée : validation serveur, jamais publiée. */
final class CapsuleController extends Controller
{
    private const LIMITS = ['problem' => 500, 'innovation' => 500, 'commitment' => 300, 'signature' => 40];

    public function show(): Response
    {
        return $this->page('capsule', 'Capsule temporelle', [
            'capsule' => $this->visitor()->capsule(),
            'old' => Session::pull('capsule_old', []),
            'errors' => Session::pull('capsule_errors', []),
        ]);
    }

    public function seal(): Response
    {
        $this->throttle('capsule');
        $fields = [];
        $errors = [];
        foreach (self::LIMITS as $name => $max) {
            $value = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $this->request->input($name)) ?? '');
            $fields[$name] = $value;
            if (mb_strlen($value) > $max) {
                $errors[$name] = 'Ce texte dépasse ' . $max . ' caractères.';
            }
        }
        foreach (['problem' => 'Décrivez le problème que vous refusez d’oublier.', 'innovation' => 'Décrivez l’innovation espérée.', 'commitment' => 'Indiquez votre engagement.'] as $name => $message) {
            if ($fields[$name] === '') {
                $errors[$name] = $message;
            }
        }
        if ($errors) {
            Session::flash('capsule_errors', $errors);
            Session::flash('capsule_old', $fields);
            $this->notice('La capsule n’est pas encore scellée : complétez les champs signalés.', 'warning');
            return $this->back('/capsule', 'capsule-form');
        }
        $this->visitor()->saveCapsule([
            'problem' => $fields['problem'],
            'innovation' => $fields['innovation'],
            'action' => $fields['commitment'],
            'signature' => $fields['signature'] !== '' ? $fields['signature'] : 'Explorateur·rice temporel·le',
        ]);
        $this->visitor()->completeMission('capsule');
        $this->notice('Capsule scellée. Elle reste privée et associée à cet appareil.');
        return $this->back('/capsule');
    }

    public function clear(): Response
    {
        $this->throttle('capsule');
        $this->visitor()->clearCapsule();
        $this->notice('Capsule effacée. Vous pouvez en écrire une nouvelle.');
        return $this->back('/capsule');
    }
}
