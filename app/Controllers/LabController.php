<?php
declare(strict_types=1);

namespace Chronos\Controllers;

use Chronos\Core\HttpException;
use Chronos\Core\Response;
use Chronos\Core\Session;
use Chronos\Repositories\MuseumRepository as Museum;
use Chronos\Services\FutureEngine;
use Chronos\Services\NouakchottEngine;

/**
 * Future Lab et mission Nouakchott 2046, entièrement côté serveur :
 * curseurs + boutons −5/+5 + exemples ; chaque envoi recalcule la simulation et l'affiche.
 */
final class LabController extends Controller
{
    public function show(): Response
    {
        $alloc = $this->savedAlloc();
        $sim = FutureEngine::simulate($alloc);
        $plan = $this->savedPlan();
        $planTotal = array_sum($plan);
        return $this->page('lab', 'Future Lab', [
            'sim' => $sim,
            'layers' => FutureEngine::worldLayers($sim),
            'world' => FutureEngine::describeWorld($sim),
            'summary' => FutureEngine::quickSummary($sim),
            'lab' => Museum::lab(),
            'missionResult' => Session::pull('mission'),
            'labErrors' => Session::pull('lab_errors', []),
            'plan' => $plan,
            'planTotal' => $planTotal,
            'outcome' => $planTotal === NouakchottEngine::BUDGET ? NouakchottEngine::simulate($plan) : null,
            'nk' => Museum::nouakchott(),
            'nkErrors' => Session::pull('nk_errors', []),
        ]);
    }

    public function save(): Response
    {
        $this->throttle('lab');
        $op = $this->request->input('op', 'save');
        $presets = Museum::lab()['presets'];

        if (preg_match('/\Apreset:(\d)\z/', $op, $m)) {
            $preset = $presets[(int) $m[1]] ?? throw new HttpException(400, 'Exemple inconnu.');
            $alloc = array_map('intval', array_intersect_key($preset['alloc'], FutureEngine::zero()));
            $this->visitor()->saveState('lab', $alloc);
            $this->recordLab($alloc);
            $this->notice('Exemple « ' . $preset['name'] . ' » chargé. Ajustez-le puis enregistrez.');
            return $this->back('/labo', 'console');
        }

        $parsed = FutureEngine::fromForm($this->request->post);
        if ($parsed['errors'] && !str_starts_with($op, 'adjust:')) {
            Session::flash('lab_errors', $parsed['errors']);
            $this->notice('La répartition n’a pas été enregistrée : corrigez les valeurs signalées.', 'warning');
            return $this->back('/labo', 'console');
        }
        $alloc = $parsed['alloc'];

        if (preg_match('/\Aadjust:([a-z]+):(-?\d+)\z/', $op, $m)) {
            if (!array_key_exists($m[1], $alloc) || !in_array((int) $m[2], [-5, 5], true)) {
                throw new HttpException(400, 'Ajustement inconnu.');
            }
            $alloc = self::adjust($alloc, $m[1], (int) $m[2], FutureEngine::BUDGET);
        } elseif ($op === 'reset') {
            $alloc = FutureEngine::zero();
        } elseif ($op !== 'save') {
            throw new HttpException(400, 'Action inconnue.');
        }

        $this->visitor()->saveState('lab', $alloc);
        $total = array_sum($alloc);
        if ($this->recordLab($alloc)) {
            $this->notice('Futur enregistré : le budget de 100 unités est entièrement réparti.');
        } elseif ($op === 'save') {
            $this->notice('Aperçu enregistré. Il reste ' . (FutureEngine::BUDGET - $total) . ' unité' . (FutureEngine::BUDGET - $total > 1 ? 's' : '') . ' à répartir.', 'warning');
        }
        return $this->back('/labo', 'console');
    }

    public function mission(): Response
    {
        $this->throttle('mission');
        $id = $this->request->input('mission');
        $mission = null;
        foreach (Museum::lab()['missions'] as $candidate) {
            if ($candidate['id'] === $id) {
                $mission = $candidate;
            }
        }
        if ($mission === null) {
            throw new HttpException(400, 'Mission inconnue.');
        }
        $evaluation = FutureEngine::evaluateMission($mission, $this->savedAlloc());
        if ($evaluation['met']) {
            $this->visitor()->completeMission('lab_' . $mission['id']);
        }
        Session::flash('mission', ['id' => $mission['id']] + $evaluation);
        return $this->back('/labo', 'mission-' . $mission['id']);
    }

    public function nouakchott(): Response
    {
        $this->throttle('nouakchott');
        $op = $this->request->input('op', 'save');
        if (preg_match('/\Apreset:([a-z]+)\z/', $op, $m)) {
            $preset = null;
            foreach (Museum::nouakchott()['presets'] as $candidate) {
                if ($candidate['id'] === $m[1]) {
                    $preset = $candidate;
                }
            }
            if ($preset === null) {
                throw new HttpException(400, 'Plan d’exemple inconnu.');
            }
            $plan = array_map('intval', array_intersect_key($preset['plan'], NouakchottEngine::zero()));
            $this->visitor()->saveState('nouakchott', $plan);
            $this->recordPlan($plan);
            $this->notice('Plan « ' . $preset['name'] . ' » chargé : ses conséquences sont affichées.');
            return $this->back('/labo', 'nouakchott');
        }

        $parsed = NouakchottEngine::fromForm($this->request->post);
        $plan = $parsed['plan'];
        $formatErrors = array_values(array_filter($parsed['errors'], static fn (string $e): bool => !str_starts_with($e, 'Plan incomplet') && !str_starts_with($e, 'Budget dépassé')));
        if ($formatErrors || array_sum($plan) > NouakchottEngine::BUDGET && !str_starts_with($op, 'adjust:')) {
            Session::flash('nk_errors', $formatErrors ?: $parsed['errors']);
            $this->notice('Le plan n’a pas été enregistré : corrigez les valeurs signalées.', 'warning');
            return $this->back('/labo', 'nouakchott');
        }
        if (preg_match('/\Aadjust:([a-z]+):(-?\d+)\z/', $op, $m)) {
            if (!array_key_exists($m[1], $plan) || !in_array((int) $m[2], [-5, 5], true)) {
                throw new HttpException(400, 'Ajustement inconnu.');
            }
            $plan = self::adjust($plan, $m[1], (int) $m[2], NouakchottEngine::BUDGET);
        } elseif ($op === 'reset') {
            $plan = NouakchottEngine::zero();
        } elseif ($op !== 'save') {
            throw new HttpException(400, 'Action inconnue.');
        }
        $this->visitor()->saveState('nouakchott', $plan);
        if ($this->recordPlan($plan)) {
            $this->notice('Plan Nouakchott 2046 validé : découvrez ses conséquences.');
        } elseif ($op === 'save') {
            Session::flash('nk_errors', NouakchottEngine::fromForm(array_map('strval', $plan))['errors']);
        }
        return $this->back('/labo', 'nouakchott');
    }

    /** Ajuste un levier de ±5 sans dépasser le budget ni descendre sous zéro. */
    private static function adjust(array $values, string $key, int $delta, int $budget): array
    {
        $values[$key] = $delta > 0
            ? $values[$key] + min($delta, max(0, $budget - array_sum($values)))
            : max(0, $values[$key] + $delta);
        return $values;
    }

    private function recordLab(array $alloc): bool
    {
        if (array_sum($alloc) !== FutureEngine::BUDGET) {
            return false;
        }
        $sim = FutureEngine::simulate($alloc);
        $this->visitor()->recordSimulation('future_lab', $alloc, array_map(static fn (array $i): int => $i['value'], $sim['indicators']), FutureEngine::VERSION);
        $this->visitor()->completeMission('lab');
        return true;
    }

    private function recordPlan(array $plan): bool
    {
        if (array_sum($plan) !== NouakchottEngine::BUDGET) {
            return false;
        }
        $outcome = NouakchottEngine::simulate($plan);
        $this->visitor()->recordSimulation('nouakchott', $plan, array_map(static fn (array $d): int => $d['value'], $outcome['dimensions']), NouakchottEngine::VERSION);
        $this->visitor()->completeMission('nouakchott');
        return true;
    }

    private function savedAlloc(): array
    {
        return self::sanitize($this->visitor()->state('lab'), FutureEngine::zero());
    }

    private function savedPlan(): array
    {
        return self::sanitize($this->visitor()->state('nouakchott'), NouakchottEngine::zero());
    }

    private static function sanitize(?array $saved, array $zero): array
    {
        $out = $zero;
        foreach ($zero as $key => $_) {
            $v = $saved[$key] ?? 0;
            $out[$key] = is_int($v) ? max(0, min(100, $v)) : 0;
        }
        return array_sum($out) > 100 ? $zero : $out;
    }
}
