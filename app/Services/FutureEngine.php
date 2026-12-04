<?php
declare(strict_types=1);

namespace Chronos\Services;

/**
 * Future Lab : modèle FICTIF et pédagogique (port PHP du moteur de référence, version 1.0.0).
 * Six leviers, 100 unités, six indicateurs bornés 0–100, aucun score global.
 */
final class FutureEngine
{
    public const VERSION = '1.0.0';
    public const BUDGET = 100;

    public const LEVERS = [
        'sante' => 'Santé',
        'education' => 'Éducation',
        'energie' => 'Énergie propre',
        'eau' => 'Eau & agriculture',
        'tech' => 'Technologie',
        'env' => 'Environnement',
    ];

    public const INDICATORS = [
        'health' => ['label' => 'Santé publique', 'base' => 25, 'weights' => ['sante' => 1.5, 'eau' => 0.7, 'env' => 0.3, 'tech' => 0.3]],
        'water' => ['label' => 'Accès à l’eau', 'base' => 20, 'weights' => ['eau' => 2, 'energie' => 0.5, 'tech' => 0.3]],
        'climate' => ['label' => 'Stabilité climatique', 'base' => 15, 'weights' => ['energie' => 1.6, 'env' => 1.2, 'tech' => 0.2],
            'penalty' => ['lever' => 'tech', 'threshold' => 30, 'rate' => 0.6, 'reason' => 'Au-delà de 30 unités, la technologie consomme beaucoup d’énergie et de matériaux : pénalité de']],
        'bio' => ['label' => 'Biodiversité', 'base' => 15, 'weights' => ['env' => 2, 'eau' => 0.4],
            'penalty' => ['lever' => 'tech', 'threshold' => 20, 'rate' => 0.4, 'reason' => 'Au-delà de 20 unités, l’extraction de métaux rares et l’artificialisation pèsent sur le vivant : pénalité de']],
        'social' => ['label' => 'Cohésion & savoir', 'base' => 20, 'weights' => ['education' => 1.8, 'sante' => 0.4, 'tech' => 0.2]],
        'innov' => ['label' => 'Innovation', 'base' => 10, 'weights' => ['tech' => 1.4, 'education' => 0.8, 'energie' => 0.3]],
    ];

    public const LEVEL_TEXT = ['solide' => 'Solide', 'moyen' => 'Moyen', 'fragile' => 'Fragile'];
    public const LEVEL_MARK = ['solide' => '●●●', 'moyen' => '●●○', 'fragile' => '●○○'];

    public static function zero(): array
    {
        return array_fill_keys(array_keys(self::LEVERS), 0);
    }

    /**
     * Lit une allocation depuis un formulaire : entiers 0–100 uniquement.
     * @return array{alloc:array<string,int>, errors:list<string>, total:int, complete:bool}
     */
    public static function fromForm(array $input): array
    {
        $alloc = self::zero();
        $errors = [];
        foreach (self::LEVERS as $key => $label) {
            $raw = $input[$key] ?? '0';
            $raw = is_string($raw) ? trim($raw) : '';
            if ($raw === '') {
                $raw = '0';
            }
            if (!ctype_digit($raw) || (int) $raw > self::BUDGET) {
                $errors[] = $label . ' : la valeur doit être un nombre entier compris entre 0 et ' . self::BUDGET . '.';
                continue;
            }
            $alloc[$key] = (int) $raw;
        }
        $total = array_sum($alloc);
        if (!$errors && $total > self::BUDGET) {
            $errors[] = 'Budget dépassé : la somme doit valoir exactement ' . self::BUDGET . ' (reçu : ' . $total . ', ' . ($total - self::BUDGET) . ' en trop).';
        }
        return ['alloc' => $alloc, 'errors' => $errors, 'total' => $total, 'complete' => !$errors && $total === self::BUDGET];
    }

    public static function levelFor(int $value): string
    {
        return $value >= 60 ? 'solide' : ($value >= 35 ? 'moyen' : 'fragile');
    }

    public static function simulate(array $input): array
    {
        $a = self::zero();
        foreach ($a as $k => $_) {
            $v = $input[$k] ?? 0;
            $a[$k] = is_int($v) || is_float($v) ? max(0, min(100, (int) $v)) : 0;
        }
        $total = array_sum($a);
        $indicators = [];
        foreach (self::INDICATORS as $key => $spec) {
            $indicators[$key] = self::indicator($key, $spec, $a);
        }
        return [
            'engineVersion' => self::VERSION,
            'alloc' => $a,
            'total' => $total,
            'complete' => $total === self::BUDGET,
            'indicators' => $indicators,
            'notes' => self::notes($a),
        ];
    }

    private static function indicator(string $key, array $spec, array $a): array
    {
        $factors = [];
        $gain = 0.0;
        foreach (self::LEVERS as $lever => $label) {
            $w = (float) ($spec['weights'][$lever] ?? 0);
            $gain += $w * $a[$lever];
            if ($w > 0 && $a[$lever] > 0) {
                $factors[] = ['lever' => $lever, 'label' => $label, 'points' => round($w * $a[$lever], 1)];
            }
        }
        $order = array_flip(array_keys(self::LEVERS));
        usort($factors, static fn (array $x, array $y): int => [$y['points'], $order[$x['lever']]] <=> [$x['points'], $order[$y['lever']]]);
        $penalty = isset($spec['penalty']) ? max(0, $a[$spec['penalty']['lever']] - $spec['penalty']['threshold']) * $spec['penalty']['rate'] : 0.0;
        $raw = $spec['base'] + $gain - $penalty;
        $value = (int) max(0, min(100, round($raw)));

        $parts = [];
        $parts[] = $factors
            ? 'Niveau de base ' . $spec['base'] . ', soutenu surtout par ' . $factors[0]['label'] . ' (+' . fmt_num($factors[0]['points']) . ' points)'
                . (isset($factors[1]) ? ' puis ' . $factors[1]['label'] . ' (+' . fmt_num($factors[1]['points']) . ')' : '') . '.'
            : 'Aucun levier utile n’est financé : l’indicateur reste à son niveau de base (' . $spec['base'] . ').';
        if (isset($spec['penalty']) && $penalty > 0) {
            $parts[] = $spec['penalty']['reason'] . ' −' . fmt_num($penalty) . ' points.';
        }
        $wasted = self::wastedLever($spec, $a);
        if ($wasted !== null) {
            $parts[] = 'Compromis : les ' . $a[$wasted] . ' unités placées en ' . self::LEVERS[$wasted] . ' apportent peu ici (+'
                . fmt_num(($spec['weights'][$wasted] ?? 0) * $a[$wasted]) . ').';
        }
        $missed = array_values(array_filter(array_keys(self::LEVERS), static fn (string $k): bool => ($spec['weights'][$k] ?? 0) >= 1 && $a[$k] === 0));
        if ($missed) {
            $best = max(array_map(static fn (string $k): float => (float) $spec['weights'][$k], $missed));
            $parts[] = 'Levier non financé : ' . implode(', ', array_map(static fn (string $k): string => self::LEVERS[$k], $missed))
                . '. Chaque tranche de 10 unités y rapporterait ici jusqu’à +' . fmt_num(10 * $best) . ' points.';
        }
        if ($raw > 100) {
            $parts[] = 'Valeur plafonnée à 100 : des unités supplémentaires seraient mieux utilisées ailleurs.';
        }
        if ($raw < 0) {
            $parts[] = 'Valeur plancher à 0 : la pénalité dépasse les gains.';
        }
        return [
            'key' => $key, 'label' => $spec['label'], 'value' => $value, 'level' => self::levelFor($value),
            'factors' => $factors, 'penalty' => round($penalty, 1), 'tradeoff' => implode(' ', $parts),
        ];
    }

    private static function wastedLever(array $spec, array $a): ?string
    {
        $candidates = array_filter(array_keys(self::LEVERS), static fn (string $k): bool => ($spec['weights'][$k] ?? 0) <= 0.3 && $a[$k] >= 20);
        if (!$candidates) {
            return null;
        }
        usort($candidates, static fn (string $x, string $y): int => $a[$y] <=> $a[$x]);
        return $candidates[0];
    }

    private static function notes(array $a): array
    {
        $notes = [];
        if ($a['tech'] > 30 && $a['env'] < 15) {
            $notes[] = 'La forte numérisation augmente la demande en énergie et en métaux rares : la biodiversité en souffre.';
        }
        if ($a['education'] < 10) {
            $notes[] = 'Sans investissement éducatif, les innovations peinent à être adoptées : peu de personnes savent les utiliser ou les réparer.';
        }
        if ($a['eau'] < 10) {
            $notes[] = 'L’eau est négligée : sécheresses et crises agricoles fragilisent la santé et les autres progrès.';
        }
        if ($a['sante'] < 10) {
            $notes[] = 'Les systèmes de santé restent fragiles : une pandémie pourrait effacer des années de progrès.';
        }
        if ($a['energie'] < 10) {
            $notes[] = 'Sans énergie propre, le réchauffement s’accélère et pèse sur tous les autres domaines.';
        }
        if ($a['env'] >= 25 && $a['tech'] < 5) {
            $notes[] = 'La nature se régénère, mais l’absence d’outils technologiques ralentit le suivi et la diffusion des solutions.';
        }
        return $notes ?: ['Votre répartition est équilibrée : les domaines se renforcent mutuellement. C’est souvent la stratégie la plus résiliente.'];
    }

    /* --------------------------- Diorama du monde --------------------------- */

    public static function worldLayers(array $sim): array
    {
        $a = $sim['alloc'];
        $t = static fn (string $k): float => $sim['indicators'][$k]['value'] / 100;
        $upTo = static fn (int $max, int $amount, int $per): int => $amount <= 0 ? 0 : min($max, (int) ceil($amount / $per));
        return [
            'tone' => ['climate' => $t('climate'), 'bio' => $t('bio'), 'water' => $t('water'), 'health' => $t('health'), 'social' => $t('social'), 'innov' => $t('innov')],
            'panels' => $upTo(8, $a['energie'], 4),
            'lamps' => $upTo(5, $a['energie'], 6),
            'trees' => $upTo(12, $a['env'], 3),
            'wells' => $a['eau'] >= 5 ? 1 : 0,
            'taps' => $upTo(4, $a['eau'], 5),
            'people' => (int) round($t('health') * 8),
            'clinicWings' => $a['sante'] <= 0 ? 0 : ($a['sante'] < 20 ? 1 : 2),
            'schoolWindows' => $upTo(4, $a['education'], 5),
            'books' => $upTo(5, $a['education'], 6),
            'antennas' => $upTo(3, $a['tech'], 12),
            'drones' => $upTo(4, $a['tech'], 12),
            'sensors' => $upTo(6, $a['tech'], 8),
        ];
    }

    /** Description textuelle du diorama (alternative accessible à l'illustration). */
    public static function describeWorld(array $sim): array
    {
        $l = self::worldLayers($sim);
        $a = $sim['alloc'];
        $pl = static fn (int $n, string $one, string $many): string => $n . ' ' . ($n > 1 ? $many : $one);
        $sky = $l['tone']['climate'] >= 0.6 ? 'ciel dégagé' : ($l['tone']['climate'] >= 0.35 ? 'ciel voilé' : 'ciel chargé de brume');
        return [
            ['label' => 'Énergie', 'text' => $a['energie'] > 0 ? $pl($l['panels'], 'panneau solaire', 'panneaux solaires') . ', ' . $pl($l['lamps'], 'lampadaire allumé', 'lampadaires allumés') . ', réseau électrique relié.' : 'aucun panneau, aucune ligne : les lampadaires restent éteints.'],
            ['label' => 'Environnement', 'text' => ($a['env'] > 0 ? $pl($l['trees'], 'arbre', 'arbres') : 'aucune plantation') . ', ' . $sky . ', végétation ' . ($l['tone']['bio'] >= 0.6 ? 'dense' : ($l['tone']['bio'] >= 0.35 ? 'clairsemée' : 'rare')) . '.'],
            ['label' => 'Accès à l’eau', 'text' => ($l['wells'] ? 'un puits' : 'pas de puits') . ', ' . ($l['taps'] ? $pl($l['taps'], 'robinet', 'robinets') : 'aucun robinet') . ', rivière ' . ($l['tone']['water'] >= 0.6 ? 'large et claire' : ($l['tone']['water'] >= 0.35 ? 'étroite' : 'presque à sec')) . '.'],
            ['label' => 'Santé', 'text' => $pl($l['people'], 'habitant visible', 'habitants visibles') . ', ' . ($l['clinicWings'] ? ($l['clinicWings'] > 1 ? 'centre de soins agrandi' : 'petit centre de soins') : 'pas de centre de soins') . '.'],
            ['label' => 'Éducation', 'text' => $a['education'] > 0 ? 'école avec ' . $pl($l['schoolWindows'], 'fenêtre éclairée', 'fenêtres éclairées') . ', ' . $pl($l['books'], 'livre', 'livres') . ' empilés.' : 'école fermée, fenêtres sombres, aucun livre.'],
            ['label' => 'Technologie', 'text' => $a['tech'] > 0 ? $pl($l['antennas'], 'antenne', 'antennes') . ', ' . $pl($l['drones'], 'drone', 'drones') . ', ' . $pl($l['sensors'], 'capteur', 'capteurs') . '.' : 'ni antenne, ni drone, ni capteur.'],
        ];
    }

    /* --------------------------- Lecture des résultats --------------------------- */

    public static function breakdown(array $ind, array $alloc): array
    {
        $spec = self::INDICATORS[$ind['key']];
        $gains = array_map(
            static fn (array $f): string => '+' . fmt_num($f['points']) . ' points grâce à ' . $f['label'] . ' (' . $alloc[$f['lever']] . ')',
            array_slice($ind['factors'], 0, 3)
        );
        $losses = [];
        if (isset($spec['penalty']) && $ind['penalty'] > 0) {
            $lever = $spec['penalty']['lever'];
            $losses[] = '−' . fmt_num($ind['penalty']) . ' points : ' . self::LEVERS[$lever] . ' dépasse ' . $spec['penalty']['threshold'] . ' unités (' . $alloc[$lever] . ')';
        }
        foreach (self::LEVERS as $k => $label) {
            $w = $spec['weights'][$k] ?? 0;
            if ($w >= 1 && $alloc[$k] === 0) {
                $losses[] = $label . ' non financé : jusqu’à +' . fmt_num(10 * $w) . ' points pour 10 unités manquées';
            }
        }
        $wasted = self::wastedLever($spec, $alloc);
        if ($wasted !== null) {
            $losses[] = $alloc[$wasted] . ' unités en ' . self::LEVERS[$wasted] . ' ne rapportent ici que +' . fmt_num(($spec['weights'][$wasted] ?? 0) * $alloc[$wasted]);
        }
        return ['base' => $spec['base'], 'gains' => $gains, 'losses' => $losses];
    }

    public static function quickSummary(array $sim): array
    {
        if ($sim['total'] <= 0) {
            return ['Répartissez vos ressources : le résumé de ce futur fictif apparaît ici dès la première unité placée.'];
        }
        $sorted = array_values($sim['indicators']);
        $order = array_flip(array_keys(self::INDICATORS));
        usort($sorted, static fn (array $x, array $y): int => [$y['value'], $order[$x['key']]] <=> [$x['value'], $order[$y['key']]]);
        [$first, $second] = $sorted;
        $last = $sorted[count($sorted) - 1];
        $count = static fn (string $lv): int => count(array_filter($sim['indicators'], static fn (array $i): bool => $i['level'] === $lv));
        $pl = static fn (int $n, string $one, string $many): string => $n . ' ' . ($n > 1 ? $many : $one);
        $out = [];
        $out[] = 'Points forts de ce futur fictif : ' . $first['label'] . ' (' . $first['value'] . ') et ' . $second['label'] . ' (' . $second['value'] . ').';
        $out[] = $pl($count('solide'), 'indicateur solide', 'indicateurs solides') . ', ' . $pl($count('moyen'), 'moyen', 'moyens') . ' et '
            . $pl($count('fragile'), 'fragile', 'fragiles') . ' sur six ; le plus bas est ' . $last['label'] . ' (' . $last['value'] . ', ' . mb_strtolower(self::LEVEL_TEXT[$last['level']]) . ').';
        $penalized = array_values(array_filter($sim['indicators'], static fn (array $i): bool => $i['penalty'] > 0));
        usort($penalized, static fn (array $x, array $y): int => $y['penalty'] <=> $x['penalty']);
        if ($penalized) {
            $out[] = 'Prix principal : la technologie retire ' . fmt_num($penalized[0]['penalty']) . ' points à ' . $penalized[0]['label']
                . (isset($penalized[1]) ? ' et pèse aussi sur ' . $penalized[1]['label'] : '') . '.';
        } else {
            $best = self::bestLeverFor($last['key'])['lever'];
            $out[] = 'Pour relever ' . $last['label'] . ', le levier le plus efficace est ' . self::LEVERS[$best] . ' ; mais le budget est partagé : chaque unité ajoutée est retirée à un autre domaine.';
        }
        if (!$sim['complete']) {
            $left = self::BUDGET - $sim['total'];
            $out[] = 'Aperçu intermédiaire : ' . $left . ' ' . ($left > 1 ? 'unités restent' : 'unité reste') . ' à répartir.';
        }
        return $out;
    }

    /* --------------------------- Missions --------------------------- */

    /** @return array{lever:string, weight:float} */
    public static function bestLeverFor(string $indicator): array
    {
        $best = ['lever' => 'sante', 'weight' => 0.0];
        foreach (self::LEVERS as $lever => $_) {
            $w = (float) (self::INDICATORS[$indicator]['weights'][$lever] ?? 0);
            if ($w > $best['weight']) {
                $best = ['lever' => $lever, 'weight' => $w];
            }
        }
        return $best;
    }

    public static function evaluateMission(array $mission, array $alloc): array
    {
        $sim = self::simulate($alloc);
        $criteria = array_map(static function (array $c) use ($sim): array {
            $value = $sim['indicators'][$c['indicator']]['value'];
            return ['indicator' => $c['indicator'], 'label' => self::INDICATORS[$c['indicator']]['label'], 'min' => $c['min'], 'value' => $value, 'met' => $value >= $c['min'], 'gap' => max(0, $c['min'] - $value)];
        }, $mission['criteria']);
        $complete = $sim['complete'];
        $met = $complete && !in_array(false, array_column($criteria, 'met'), true);
        if (!$complete) {
            $left = self::BUDGET - $sim['total'];
            $feedback = 'Répartissez encore ' . $left . ' ' . ($left > 1 ? 'unités' : 'unité') . ' : une mission s’évalue sur un budget de ' . self::BUDGET . ' entièrement réparti.';
        } elseif ($met) {
            $feedback = $mission['success'];
        } else {
            $failing = array_values(array_filter($criteria, static fn (array $c): bool => !$c['met']));
            $lines = array_map(static function (array $c): string {
                $best = self::bestLeverFor($c['indicator']);
                return $c['label'] . ' est à ' . $c['value'] . ' pour ' . $c['min'] . ' attendus (il manque ' . $c['gap'] . ') : le levier le plus efficace est '
                    . self::LEVERS[$best['lever']] . ' (+' . fmt_num($best['weight']) . ' point par unité).';
            }, $failing);
            $first = $failing[0];
            $best = self::bestLeverFor($first['indicator']);
            $weights = self::INDICATORS[$first['indicator']]['weights'];
            $donors = array_values(array_filter(array_keys(self::LEVERS), static fn (string $k): bool => $k !== $best['lever'] && $sim['alloc'][$k] > 0));
            usort($donors, static fn (string $x, string $y): int => [($weights[$x] ?? 0), $sim['alloc'][$y]] <=> [($weights[$y] ?? 0), $sim['alloc'][$x]]);
            $tradeoff = '';
            if ($donors) {
                $donor = $donors[0];
                $hurt = array_map(static fn (array $c): string => $c['label'], array_filter($criteria, static fn (array $c): bool => $c['met'] && (self::INDICATORS[$c['indicator']]['weights'][$donor] ?? 0) >= 1));
                $tradeoff = ' Les unités viendront d’un autre levier, par exemple ' . self::LEVERS[$donor] . ($hurt ? ' : surveillez ' . implode(', ', $hurt) . ', qui en dépend' : '') . '.';
            }
            $feedback = 'Pas encore. ' . implode(' ', $lines) . $tradeoff . ' Essayez à nouveau : il n’y a pas une seule bonne réponse.';
        }
        return ['complete' => $complete, 'met' => $met, 'criteria' => $criteria, 'feedback' => $feedback];
    }
}
