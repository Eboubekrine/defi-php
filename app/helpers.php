<?php
declare(strict_types=1);

use Chronos\Core\Csrf;

/** Échappement HTML systématique de toute donnée affichée (protection XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

/** Nombre au format français, une décimale au plus : 7 ; 7,5. */
function fmt_num(float|int $value): string
{
    $rounded = round((float) $value, 1);
    if (abs($rounded - round($rounded)) < 1e-9) {
        return (string) (int) round($rounded);
    }
    return str_replace('.', ',', (string) $rounded);
}

/** « a », « a et b », « a, b et c ». */
function list_fr(array $items): string
{
    $items = array_values($items);
    if (count($items) <= 1) {
        return implode('', $items);
    }
    $last = array_pop($items);
    return implode(', ', $items) . ' et ' . $last;
}

function lcfirst_utf8(string $text): string
{
    return mb_strtolower(mb_substr($text, 0, 1)) . mb_substr($text, 1);
}

function pad2(int $n): string
{
    return str_pad((string) $n, 2, '0', STR_PAD_LEFT);
}

function text_limit(string $value, int $length): string
{
    return mb_substr($value, 0, $length);
}

function csrf_field(): string
{
    return Csrf::field();
}

function status_badge(string $status): string
{
    $historic = $status === 'historique';
    return '<span class="badge ' . ($historic ? 'badge-history' : 'badge-fiction') . '">'
        . ($historic ? '◆ Fait historique' : '◇ Scénario fictif') . '</span>';
}

function icon_mark(): string
{
    return '<svg viewBox="0 0 48 48" aria-hidden="true" class="mark"><path d="M40 13.5A19 19 0 1 0 40 34.5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" fill="none"/><circle cx="24" cy="24" r="11" stroke="#54E6E7" stroke-width="1.5" stroke-dasharray="2 3" fill="none"/><path d="M19 17h10l-5 7 5 7H19l5-7z" fill="#E9C77B"/><circle cx="40" cy="13.5" r="2" fill="#50C99A"/></svg>';
}

/** Portail central : ses anneaux s'allument par paliers de restauration (--p en pourcentage). */
function portal(int $percent, string $class = ''): string
{
    $tier = min(5, intdiv($percent, 25) + 1);
    return '<div class="portal tier-' . $tier . ' ' . e($class) . '" style="--p:' . $percent . '" aria-hidden="true">'
        . '<span class="portal-ring ring-one"></span><span class="portal-ring ring-two"></span><span class="portal-ring ring-three"></span>'
        . '<span class="portal-arc"></span>'
        . '<div class="portal-core"><strong>' . $percent . '%</strong><small>portail restauré</small></div></div>';
}

function eyebrow(string $text): string
{
    return '<p class="eyebrow">' . e($text) . '</p>';
}

/** Lien de retour sûr : chemin local uniquement (pas de redirection ouverte, pas d'en-tête injecté). */
function safe_path(mixed $candidate, string $fallback = '/'): string
{
    $path = is_string($candidate) ? $candidate : '';
    if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\') || preg_match('/[\x00-\x1F\x7F]/', $path)) {
        return $fallback;
    }
    return $path;
}
