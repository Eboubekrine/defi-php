<?php
declare(strict_types=1);

namespace Chronos\Services;

/**
 * Mission « Construire Nouakchott 2046 » : simulation FICTIVE et pédagogique (port PHP du moteur 1.0.0).
 * Coefficients, seuils et synergies sont des hypothèses simplifiées, jamais une prévision.
 */
final class NouakchottEngine
{
    public const VERSION = '1.0.0';
    public const BUDGET = 100;
    public const BASE_LEVEL = 15;

    public const INVESTMENTS = [
        'solaire' => 'Énergie solaire',
        'transports' => 'Transports publics',
        'cotiere' => 'Protection côtière',
        'eau' => 'Gestion de l’eau',
        'recyclage' => 'Recyclage',
        'numerique' => 'Éducation numérique',
    ];

    public const DIMENSIONS = [
        'durabilite' => 'Durabilité',
        'economie' => 'Économie',
        'qualite' => 'Qualité de vie',
        'inclusion' => 'Inclusion sociale',
        'resilience' => 'Résilience climatique',
    ];

    private const COEFFICIENTS = [
        'solaire' => ['durabilite' => 1.0, 'economie' => 0.6, 'qualite' => 0.3, 'inclusion' => 0.2, 'resilience' => 0.3],
        'transports' => ['durabilite' => 0.6, 'economie' => 0.8, 'qualite' => 0.8, 'inclusion' => 0.8, 'resilience' => 0.1],
        'cotiere' => ['durabilite' => 0.2, 'economie' => 0.1, 'qualite' => 0.2, 'inclusion' => 0.2, 'resilience' => 1.6],
        'eau' => ['durabilite' => 0.5, 'economie' => 0.3, 'qualite' => 0.8, 'inclusion' => 0.6, 'resilience' => 0.6],
        'recyclage' => ['durabilite' => 0.9, 'economie' => 0.4, 'qualite' => 0.5, 'inclusion' => 0.3, 'resilience' => 0.2],
        'numerique' => ['durabilite' => 0.2, 'economie' => 0.9, 'qualite' => 0.4, 'inclusion' => 1.0, 'resilience' => 0.1],
    ];

    private const SYNERGIES = [
        ['id' => 'solaire-eau', 'pair' => ['solaire', 'eau'], 'cap' => 25, 'bonus' => ['qualite' => 0.4, 'resilience' => 0.3],
            'text' => 'L’énergie solaire alimente le pompage et le dessalement : l’eau devient plus sûre et moins chère à produire.'],
        ['id' => 'transports-numerique', 'pair' => ['transports', 'numerique'], 'cap' => 25, 'bonus' => ['inclusion' => 0.5, 'economie' => 0.4],
            'text' => 'Les bus relient les quartiers périphériques aux écoles connectées et aux emplois : se former mène plus facilement à travailler.'],
    ];

    private const COASTAL_MIN = 15;
    private const COASTAL_CAP = 35;
    private const COASTAL_GOOD = 25;
    private const WATER_MIN = 10;
    private const WATER_CAP = 50;
    private const COASTAL_HEAVY = 50;
    private const FLOOD_DAMAGE = ['economie' => 8, 'qualite' => 6];

    private const WITH_ARTICLE = ['durabilite' => 'la durabilité', 'economie' => 'l’économie', 'qualite' => 'la qualité de vie', 'inclusion' => 'l’inclusion sociale', 'resilience' => 'la résilience climatique'];
    private const INVESTMENT_THE = ['solaire' => 'l’énergie solaire', 'transports' => 'les transports publics', 'cotiere' => 'la protection côtière', 'eau' => 'la gestion de l’eau', 'recyclage' => 'le recyclage', 'numerique' => 'l’éducation numérique'];
    private const INVESTMENT_TO = ['solaire' => 'à l’énergie solaire', 'transports' => 'aux transports publics', 'cotiere' => 'à la protection côtière', 'eau' => 'à la gestion de l’eau', 'recyclage' => 'au recyclage', 'numerique' => 'à l’éducation numérique'];
    private const ROLE = [
        'durabilite' => 'La durabilité mesure ce que la ville prélève et rejette : énergie, déchets, déplacements.',
        'economie' => 'L’économie suit l’activité et l’emploi que les investissements créent à court terme.',
        'qualite' => 'La qualité de vie dépend de l’eau, des déplacements quotidiens et d’un environnement sain.',
        'inclusion' => 'L’inclusion sociale mesure si les quartiers éloignés et les jeunes profitent eux aussi du plan.',
        'resilience' => 'La résilience climatique mesure la capacité de la ville à encaisser la montée de la mer, les tempêtes et la chaleur.',
    ];
    public const LEVEL_TEXT = ['critique' => 'Critique', 'fragile' => 'Fragile', 'correct' => 'Correct', 'solide' => 'Solide'];

    public static function zero(): array
    {
        return array_fill_keys(array_keys(self::INVESTMENTS), 0);
    }

    /** @return array{plan:array<string,int>, errors:list<string>, total:int, complete:bool} */
    public static function fromForm(array $input): array
    {
        $plan = self::zero();
        $errors = [];
        foreach (self::INVESTMENTS as $key => $label) {
            $raw = $input[$key] ?? '0';
            $raw = is_string($raw) ? trim($raw) : '';
            if ($raw === '') {
                $raw = '0';
            }
            if (!ctype_digit($raw) || (int) $raw > self::BUDGET) {
                $errors[] = $label . ' : la valeur doit être un nombre entier compris entre 0 et ' . self::BUDGET . '.';
                continue;
            }
            $plan[$key] = (int) $raw;
        }
        $total = array_sum($plan);
        if (!$errors && $total !== self::BUDGET) {
            $errors[] = $total < self::BUDGET
                ? 'Plan incomplet : il reste ' . (self::BUDGET - $total) . ' point' . (self::BUDGET - $total > 1 ? 's' : '') . ' à répartir (total ' . $total . ' sur ' . self::BUDGET . ').'
                : 'Budget dépassé : retirez ' . ($total - self::BUDGET) . ' point' . ($total - self::BUDGET > 1 ? 's' : '') . ' (total ' . $total . ' sur ' . self::BUDGET . ').';
        }
        return ['plan' => $plan, 'errors' => $errors, 'total' => $total, 'complete' => !$errors];
    }

    public static function effectivePoints(int $x): float
    {
        $a = min($x, 25);
        $b = max(0, min($x, 50) - 25);
        $c = max(0, $x - 50);
        return $a + $b * 0.5 + $c * 0.25;
    }

    public static function levelFor(int $value): string
    {
        return $value >= 65 ? 'solide' : ($value >= 45 ? 'correct' : ($value >= 25 ? 'fragile' : 'critique'));
    }

    /** Simulation d'un plan complet (100 points). */
    public static function simulate(array $plan): array
    {
        $p = self::zero();
        foreach ($p as $k => $_) {
            $p[$k] = max(0, min(100, (int) ($plan[$k] ?? 0)));
        }
        $synergies = [];
        foreach (self::SYNERGIES as $s) {
            if (min($p[$s['pair'][0]], $p[$s['pair'][1]]) > 0) {
                $synergies[] = $s['id'];
            }
        }
        $dimensions = [];
        foreach (self::DIMENSIONS as $key => $_) {
            $dimensions[$key] = self::dimension($key, $p);
        }
        return [
            'engineVersion' => self::VERSION,
            'plan' => $p,
            'dimensions' => $dimensions,
            'floodRisk' => $p['cotiere'] < self::COASTAL_MIN,
            'synergies' => $synergies,
            'notes' => self::notes($p, $dimensions, $synergies),
        ];
    }

    private static function dimension(string $key, array $p): array
    {
        $order = array_flip(array_keys(self::INVESTMENTS));
        $contributions = [];
        foreach (self::INVESTMENTS as $k => $label) {
            $points = round(self::effectivePoints($p[$k]) * self::COEFFICIENTS[$k][$key], 1);
            if ($points > 0) {
                $contributions[] = ['key' => $k, 'label' => $label, 'points' => $points];
            }
        }
        usort($contributions, static fn (array $a, array $b): int => [$b['points'], $order[$a['key']]] <=> [$a['points'], $order[$b['key']]]);

        $synergy = 0.0;
        $active = [];
        foreach (self::SYNERGIES as $s) {
            $rate = $s['bonus'][$key] ?? 0;
            if (!$rate) {
                continue;
            }
            $m = min($p[$s['pair'][0]], $p[$s['pair'][1]], $s['cap']);
            if ($m > 0) {
                $synergy += $m * $rate;
                $active[] = $s['text'];
            }
        }
        $raw = self::BASE_LEVEL + array_sum(array_column($contributions, 'points')) + $synergy;
        $damage = $p['cotiere'] < self::COASTAL_MIN ? (self::FLOOD_DAMAGE[$key] ?? 0) : 0;
        $raw -= $damage;
        $capped = false;
        if ($key === 'resilience' && $p['cotiere'] < self::COASTAL_MIN && $raw > self::COASTAL_CAP) {
            $raw = self::COASTAL_CAP;
            $capped = true;
        }
        if ($key === 'qualite' && $p['eau'] < self::WATER_MIN && $raw > self::WATER_CAP) {
            $raw = self::WATER_CAP;
            $capped = true;
        }
        $value = (int) max(0, min(100, round($raw)));

        $parts = [self::ROLE[$key]];
        $top = array_slice($contributions, 0, 2);
        $parts[] = $top
            ? 'Dans ce plan, elle progresse surtout grâce ' . list_fr(array_map(static fn (array $c): string => self::INVESTMENT_TO[$c['key']], $top)) . '.'
            : 'Aucun investissement de ce plan ne la fait progresser : elle reste à son niveau de départ.';
        if ($key === 'resilience') {
            if ($p['cotiere'] < self::COASTAL_MIN) {
                $parts[] = 'Avec moins de ' . self::COASTAL_MIN . ' points pour la protection côtière, les quartiers bas restent exposés à la submersion : la résilience ne peut pas dépasser ' . self::COASTAL_CAP . ', quels que soient les autres choix.';
            } elseif ($p['cotiere'] < self::COASTAL_GOOD) {
                $parts[] = 'La protection côtière existe mais reste partielle : une forte tempête pourrait encore inonder les zones basses.';
            } else {
                $parts[] = 'La protection côtière est suffisante pour contenir les tempêtes ordinaires dans ce modèle.';
            }
        }
        if ($damage > 0) {
            $parts[] = 'Sans protection côtière suffisante, les inondations régulières coûtent ' . $damage . ' points : dégâts, routes coupées, activité interrompue.';
        }
        if ($key === 'qualite' && $p['eau'] < self::WATER_MIN) {
            $parts[] = 'Avec moins de ' . self::WATER_MIN . ' points pour l’eau, les coupures et les pénuries pèsent sur chaque foyer : la qualité de vie ne peut pas dépasser ' . self::WATER_CAP . '.';
        }
        if ($key === 'economie' && $p['cotiere'] >= self::COASTAL_HEAVY) {
            $parts[] = 'La digue protège l’avenir mais crée peu d’activité aujourd’hui : chaque point qui y va manque aux secteurs qui créent des emplois.';
        }
        foreach ($active as $text) {
            $parts[] = 'Synergie : ' . lcfirst_utf8($text);
        }
        foreach ($contributions as $c) {
            if ($p[$c['key']] > 50) {
                $parts[] = 'Au-delà de 50 points, ' . self::INVESTMENT_THE[$c['key']] . ' rapporte de moins en moins : les rendements sont décroissants.';
                break;
            }
        }
        $level = self::levelFor($value);
        return [
            'key' => $key, 'label' => self::DIMENSIONS[$key], 'value' => $value, 'level' => $level, 'levelText' => self::LEVEL_TEXT[$level],
            'contributions' => $contributions, 'synergy' => round($synergy, 1), 'capped' => $capped, 'explanation' => implode(' ', $parts),
        ];
    }

    private static function notes(array $p, array $dims, array $synergies): array
    {
        $notes = [];
        if ($p['cotiere'] < self::COASTAL_MIN) {
            $notes[] = 'Risque de submersion : avec ' . $p['cotiere'] . ' point' . ($p['cotiere'] > 1 ? 's' : '') . ' pour la protection côtière, la mer peut envahir les quartiers bas lors des tempêtes. Les autres progrès restent fragiles tant que la côte n’est pas protégée.';
        }
        if ($p['cotiere'] >= self::COASTAL_HEAVY) {
            $notes[] = 'Une digue très coûteuse : la ville est à l’abri de la mer, mais l’économie, l’inclusion et la qualité de vie progressent peu. Protéger ne suffit pas à faire vivre une ville.';
        }
        if ($p['eau'] < self::WATER_MIN) {
            $notes[] = 'Eau négligée : dans une ville entourée de désert, le manque d’eau limite la qualité de vie, quoi qu’on investisse ailleurs.';
        }
        if ($p['solaire'] >= 20 && $p['eau'] < 10) {
            $notes[] = 'Synergie manquée : l’énergie solaire pourrait alimenter le dessalement, mais le réseau d’eau n’est pas financé.';
        }
        if ($p['transports'] >= 20 && $p['numerique'] < 10) {
            $notes[] = 'Synergie manquée : les bus desservent les quartiers, mais peu d’écoles connectées pour former les jeunes qui les empruntent.';
        }
        if ($p['numerique'] >= 20 && $p['transports'] < 10) {
            $notes[] = 'Synergie manquée : les jeunes se forment en ligne, mais sans transports publics les emplois restent hors de portée.';
        }
        if (count($synergies) === 2 && $p['cotiere'] >= self::COASTAL_GOOD) {
            $notes[] = 'Plan diversifié : les deux synergies jouent et la côte est protégée, au prix de rendements plus modestes sur chaque dimension prise seule.';
        }
        $order = array_flip(array_keys(self::DIMENSIONS));
        $sorted = array_values($dims);
        usort($sorted, static fn (array $a, array $b): int => [$b['value'], $order[$a['key']]] <=> [$a['value'], $order[$b['key']]]);
        $best = $sorted[0];
        $worst = $sorted[count($sorted) - 1];
        $notes[] = $best['value'] - $worst['value'] >= 15
            ? 'Compromis principal : votre plan privilégie ' . self::WITH_ARTICLE[$best['key']] . ' (' . $best['value'] . '/100, ' . mb_strtolower($best['levelText']) . ') ; '
                . self::WITH_ARTICLE[$worst['key']] . ' progresse le moins (' . $worst['value'] . '/100, ' . mb_strtolower($worst['levelText']) . ').'
            : 'Aucune dimension ne domine : le plan avance partout, sans excellence nulle part. Un autre plan pourrait faire mieux sur l’une, jamais sur toutes.';
        return array_slice($notes, 0, 3);
    }
}
