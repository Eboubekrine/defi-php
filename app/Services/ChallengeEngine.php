<?php
declare(strict_types=1);

namespace Chronos\Services;

/**
 * Memory Challenge : évaluation pure et déterministe des cinq types de défis (port PHP du moteur de référence).
 *
 * Aucune horloge, aucun hasard, aucun état : mêmes entrées => même résultat, essais illimités sans pénalité.
 * La solution n'est jamais envoyée au navigateur : toute la vérification a lieu ici, côté serveur.
 */
final class ChallengeEngine
{
    public const TYPES = [
        'fact-or-fiction' => ['label' => 'Scanner de réalité', 'instruction' => 'Fait sourcé ou fiction du musée ? Classe chaque fragment.'],
        'fragments' => ['label' => 'Fragments de mémoire', 'instruction' => 'Complète chaque trou du récit.'],
        'timeline' => ['label' => 'Reconstruction temporelle', 'instruction' => 'Remets les mémoires dans l’ordre, du plus ancien au plus lointain.'],
        'innovation' => ['label' => 'Découverte d’innovation', 'instruction' => 'Relie chaque élément à son rôle.'],
        'decision' => ['label' => 'Conseil du futur', 'instruction' => 'Choisis une position, puis la valeur qui la justifie.'],
    ];

    /**
     * @return array{correct:bool, valid:bool, explanation:string, hint?:string, items?:array<string,array{ok:bool,message?:string}>, score:array{right:int,total:int}, tradeoffs?:list<array{optionId:string,defensible:bool,text:string}>}
     */
    public static function evaluate(array $challenge, mixed $answer): array
    {
        return match ($challenge['type'] ?? null) {
            'fact-or-fiction' => self::factOrFiction($challenge, $answer),
            'fragments' => self::fragments($challenge, $answer),
            'timeline' => self::timeline($challenge, $answer),
            'innovation' => self::innovation($challenge, $answer),
            'decision' => self::decision($challenge, $answer),
            default => self::invalid(null, 'Ce défi est introuvable. Retourne à l’exposition pour en choisir un autre.'),
        };
    }

    /**
     * Construit la réponse à partir du formulaire HTML (sans JavaScript).
     * Les champs vides sont ignorés pour que le moteur signale une réponse incomplète.
     */
    public static function answerFromForm(array $challenge, array $post): mixed
    {
        $map = static function (mixed $value): array {
            if (!is_array($value)) {
                return [];
            }
            $out = [];
            foreach ($value as $k => $v) {
                if (is_string($k) && is_string($v) && $v !== '') {
                    $out[$k] = $v;
                }
            }
            return $out;
        };
        switch ($challenge['type']) {
            case 'fact-or-fiction':
                return $map($post['verdict'] ?? null);
            case 'fragments':
                return $map($post['blank'] ?? null);
            case 'innovation':
                return $map($post['role'] ?? null);
            case 'decision':
                return [
                    'optionId' => is_string($post['option'] ?? null) ? $post['option'] : '',
                    'criterionId' => is_string($post['criterion'] ?? null) ? $post['criterion'] : '',
                ];
            case 'timeline':
                // position[eventId] = 1..n  =>  liste ordonnée d'identifiants
                $positions = $map($post['position'] ?? null);
                $ids = array_column($challenge['events'], 'id');
                if (count($positions) !== count($ids)) {
                    return null;
                }
                $ordered = [];
                foreach ($positions as $id => $position) {
                    if (!in_array($id, $ids, true) || !ctype_digit($position)) {
                        return null;
                    }
                    $slot = (int) $position;
                    if ($slot < 1 || $slot > count($ids) || isset($ordered[$slot])) {
                        return null;
                    }
                    $ordered[$slot] = $id;
                }
                ksort($ordered);
                return array_values($ordered);
        }
        return null;
    }

    /** Valeurs à réafficher dans le formulaire après un essai (identifiants uniquement). */
    public static function formValues(array $challenge, mixed $answer): array
    {
        if ($challenge['type'] === 'timeline' && is_array($answer) && array_is_list($answer)) {
            $values = [];
            foreach ($answer as $i => $id) {
                $values[(string) $id] = (string) ($i + 1);
            }
            return $values;
        }
        return is_array($answer) ? $answer : [];
    }

    /** Réponse juste (tests et affichage de la solution après réussite). */
    public static function correctAnswer(array $challenge): mixed
    {
        switch ($challenge['type']) {
            case 'fact-or-fiction':
                return array_column($challenge['statements'], 'verdict', 'id');
            case 'fragments':
            case 'innovation':
                return $challenge['solution'];
            case 'timeline':
                $events = $challenge['events'];
                $indexed = array_map(null, array_keys($events), $events);
                usort($indexed, static fn (array $a, array $b): int => [$a[1]['year'], $a[0]] <=> [$b[1]['year'], $b[0]]);
                return array_map(static fn (array $x): string => $x[1]['id'], $indexed);
            case 'decision':
                foreach ($challenge['options'] as $option) {
                    if ($option['defensible'] && $option['strengths']) {
                        return ['optionId' => $option['id'], 'criterionId' => $option['strengths'][0]];
                    }
                }
                return ['optionId' => $challenge['options'][0]['id'] ?? '', 'criterionId' => ''];
        }
        return null;
    }

    /* ------------------------------------------------------------------ */

    private static function factOrFiction(array $c, mixed $answer): array
    {
        $ids = array_column($c['statements'], 'id');
        $read = self::readMapping($answer, $ids, ['fait', 'fiction'], false);
        if (!$read['ok']) {
            return self::invalid($c, 'Classe chaque affirmation, fait ou fiction, avant de valider.');
        }
        $items = [];
        $right = 0;
        foreach ($c['statements'] as $s) {
            $ok = $read['map'][$s['id']] === $s['verdict'];
            $right += $ok ? 1 : 0;
            $items[$s['id']] = ['ok' => $ok, 'message' => $s['explanation']];
        }
        $total = count($c['statements']);
        return self::result($c, $right, $total, $items, sprintf(
            '%s : %d %s sur %d %s. Relis les explications des affirmations à revoir.',
            self::lead($right, $total), $right, self::plural($right, 'affirmation'), $total,
            $right > 1 ? 'sont bien classées' : 'est bien classée'
        ));
    }

    private static function fragments(array $c, mixed $answer): array
    {
        $blanks = array_keys($c['solution']);
        $read = self::readMapping($answer, $blanks, array_column($c['fragments'], 'id'), true);
        if (!$read['ok']) {
            return self::invalid($c, $read['reason'] === 'duplicate'
                ? 'Chaque fragment ne peut être utilisé qu’une seule fois. Change l’un des deux avant de valider.'
                : 'Remplis chaque trou du récit avec un fragment avant de valider.');
        }
        $items = [];
        $right = 0;
        foreach ($blanks as $b) {
            $ok = $read['map'][$b] === $c['solution'][$b];
            $right += $ok ? 1 : 0;
            $items[$b] = ['ok' => $ok];
        }
        $total = count($blanks);
        return self::result($c, $right, $total, $items, sprintf(
            '%s : %d %s sur %d %s. Relis le récit à voix haute : chaque fragment doit raconter la même histoire.',
            self::lead($right, $total), $right, self::plural($right, 'trou'), $total,
            $right > 1 ? 'sont bien remplis' : 'est bien rempli'
        ));
    }

    private static function timeline(array $c, mixed $answer): array
    {
        $ids = array_column($c['events'], 'id');
        if (!is_array($answer) || !array_is_list($answer) || count($answer) !== count($ids)
            || count(array_unique($answer)) !== count($ids)
            || array_diff($answer, $ids) !== []) {
            return self::invalid($c, 'Place tous les jalons, chacun une seule fois, avant de valider.');
        }
        $years = array_column($c['events'], 'year', 'id');
        $expected = array_values($years);
        sort($expected);
        $items = [];
        $right = 0;
        foreach ($answer as $i => $id) {
            $ok = $years[$id] === $expected[$i];
            $right += $ok ? 1 : 0;
            $items[$id] = ['ok' => $ok];
        }
        $total = count($ids);
        return self::result($c, $right, $total, $items, sprintf(
            '%s : %d %s sur %d %s. Cherche d’abord le jalon le plus ancien, puis celui qui vient juste après.',
            self::lead($right, $total), $right, self::plural($right, 'jalon'), $total,
            $right > 1 ? 'sont à la bonne place' : 'est à la bonne place'
        ));
    }

    private static function innovation(array $c, mixed $answer): array
    {
        $components = array_column($c['components'], 'id');
        $read = self::readMapping($answer, $components, array_column($c['roles'], 'id'), true);
        if (!$read['ok']) {
            return self::invalid($c, $read['reason'] === 'duplicate'
                ? 'Chaque rôle ne peut être relié qu’à un seul élément. Change l’une des associations avant de valider.'
                : 'Relie chaque élément à un rôle avant de valider.');
        }
        $items = [];
        $right = 0;
        foreach ($components as $id) {
            $ok = $read['map'][$id] === $c['solution'][$id];
            $right += $ok ? 1 : 0;
            $items[$id] = ['ok' => $ok];
        }
        $total = count($components);
        return self::result($c, $right, $total, $items, sprintf(
            '%s : %d %s sur %d %s. Relis la fiche de l’exposition : le mécanisme y est décrit étape par étape.',
            self::lead($right, $total), $right, self::plural($right, 'association'), $total,
            $right > 1 ? 'sont justes' : 'est juste'
        ));
    }

    private static function decision(array $c, mixed $answer): array
    {
        $message = 'Choisis une option et la valeur qui la justifie avant de valider.';
        if (!is_array($answer) || array_keys($answer) !== ['optionId', 'criterionId']) {
            return self::invalid($c, $message);
        }
        $option = null;
        foreach ($c['options'] as $o) {
            if ($o['id'] === $answer['optionId']) {
                $option = $o;
            }
        }
        $criterion = null;
        foreach ($c['criteria'] as $k) {
            if ($k['id'] === $answer['criterionId']) {
                $criterion = $k;
            }
        }
        if ($option === null || $criterion === null) {
            return self::invalid($c, $message);
        }
        $tradeoffs = array_map(
            static fn (array $o): array => ['optionId' => $o['id'], 'defensible' => (bool) $o['defensible'], 'text' => $o['tradeoff']],
            $c['options']
        );
        if (!$option['defensible']) {
            return self::result($c, 0, 1, [$option['id'] => ['ok' => false, 'message' => $option['tradeoff']]],
                'Ce choix pose un problème : ' . $option['tradeoff'] . ' D’autres options se défendent, chacune avec ses compromis.');
        }
        if (!in_array($criterion['id'], $option['strengths'], true)) {
            return self::result($c, 0, 1, [$option['id'] => ['ok' => false, 'message' => $option['tradeoff']]],
                'Ton choix se défend, mais la valeur retenue (' . $criterion['text'] . ') n’est pas ce qu’il sert le mieux. Voici son compromis : '
                . $option['tradeoff'] . ' Cherche la valeur qui explique vraiment ton choix.');
        }
        $others = count(array_filter($c['options'], static fn (array $o): bool => $o['defensible'] && $o['id'] !== $option['id']));
        $success = $c['explanation'] . ' Ton choix, avec ses compromis : ' . $option['tradeoff']
            . ($others > 0 ? ' ' . ($others > 1 ? 'D’autres options se défendent aussi' : 'Une autre option se défend aussi') . ' : le détail des compromis est donné ci-dessous.' : '');
        return self::result($c, 1, 1, [$option['id'] => ['ok' => true, 'message' => $option['tradeoff']]], '', $tradeoffs, $success);
    }

    /* ------------------------------------------------------------------ */

    /** @return array{ok:bool, reason?:string, map?:array<string,string>} */
    private static function readMapping(mixed $answer, array $keys, array $allowed, bool $distinct): array
    {
        if (!is_array($answer) || ($answer !== [] && array_is_list($answer))) {
            return ['ok' => false, 'reason' => 'shape'];
        }
        foreach (array_keys($answer) as $k) {
            if (!in_array((string) $k, $keys, true)) {
                return ['ok' => false, 'reason' => 'shape'];
            }
        }
        $map = [];
        foreach ($keys as $k) {
            if (!array_key_exists($k, $answer)) {
                return ['ok' => false, 'reason' => 'missing'];
            }
            if (!is_string($answer[$k]) || !in_array($answer[$k], $allowed, true)) {
                return ['ok' => false, 'reason' => 'shape'];
            }
            $map[$k] = $answer[$k];
        }
        if ($distinct && count(array_unique($map)) !== count($keys)) {
            return ['ok' => false, 'reason' => 'duplicate'];
        }
        return ['ok' => true, 'map' => $map];
    }

    private static function invalid(?array $c, string $explanation): array
    {
        return ['correct' => false, 'valid' => false, 'explanation' => $explanation, 'score' => ['right' => 0, 'total' => 0]]
            + ($c !== null ? ['hint' => $c['hint']] : []);
    }

    private static function result(array $c, int $right, int $total, array $items, string $miss, ?array $tradeoffs = null, ?string $success = null): array
    {
        $correct = $right === $total;
        $out = [
            'correct' => $correct,
            'valid' => true,
            'explanation' => $correct ? ($success ?? $c['explanation']) : $miss . ' Les essais sont illimités et sans pénalité : réessaie quand tu veux.',
            'items' => $items,
            'score' => ['right' => $right, 'total' => $total],
        ];
        if (!$correct) {
            $out['hint'] = $c['hint'];
        }
        if ($correct && $tradeoffs !== null) {
            $out['tradeoffs'] = $tradeoffs;
        }
        return $out;
    }

    /** Accroche honnête : jamais « Presque » quand rien n'est juste. */
    public static function lead(int $right, int $total): string
    {
        if ($right <= 0) {
            return 'Pas encore';
        }
        return $right >= $total - 1 ? 'Presque' : 'En bonne voie';
    }

    private static function plural(int $n, string $word): string
    {
        return $n > 1 ? $word . 's' : $word;
    }
}
