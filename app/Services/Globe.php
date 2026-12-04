<?php
declare(strict_types=1);

namespace Chronos\Services;

/**
 * Globe de « Terre 2046 » calculé en PHP : projection orthographique des terres émergées
 * (Natural Earth 1:110m, domaine public), des méridiens et des archives du musée, rendue en SVG.
 * Aucun JavaScript, aucune bibliothèque : uniquement de la trigonométrie côté serveur.
 * Le résultat est mis en cache sur disque par région (le calcul est déterministe).
 */
final class Globe
{
    private const SIZE = 480;
    private const RADIUS = 220;
    private const CACHE_VERSION = 'g3';

    /**
     * @param array{0:float,1:float} $rotation rotation [λ, φ] (même convention que d3 : le centre est (−λ, −φ))
     * @param list<array{id:string,lat:float,lon:float,status:string,title:string}> $markers
     */
    public static function svg(array $rotation, array $markers, string $label): string
    {
        $lon0 = -(float) $rotation[0];
        $lat0 = -(float) $rotation[1];
        $base = self::cached(sprintf('%s-%.1f-%.1f', self::CACHE_VERSION, $lon0, $lat0), static fn (): string => self::baseLayers($lon0, $lat0));

        $c = self::SIZE / 2;
        $dots = '';
        foreach ($markers as $i => $m) {
            [$x, $y, $visible] = self::project((float) $m['lon'], (float) $m['lat'], $lon0, $lat0);
            if (!$visible) {
                continue;
            }
            $cls = $m['status'] === 'fiction' ? 'mk-fiction' : 'mk-history';
            $dots .= sprintf(
                '<a href="/exposition/%s" class="globe-marker %s" style="--d:%dms"><title>%s</title><circle cx="%.1f" cy="%.1f" r="5"/><circle class="pulse" cx="%.1f" cy="%.1f" r="5"/></a>',
                e($m['id']), $cls, ($i % 7) * 260, e($m['title']), $c + $x * self::RADIUS, $c - $y * self::RADIUS, $c + $x * self::RADIUS, $c - $y * self::RADIUS
            );
        }
        return '<svg class="globe-svg" viewBox="0 0 ' . self::SIZE . ' ' . self::SIZE . '" role="img" aria-label="' . e($label) . '">'
            . $base . '<g class="globe-markers">' . $dots . '</g></svg>';
    }

    /**
     * Projection orthographique. Retourne [x, y, visible] avec x, y dans [−1, 1].
     * Un point de l'hémisphère caché est ramené sur le limbe (bord du disque).
     *
     * @return array{0:float,1:float,2:bool}
     */
    public static function project(float $lon, float $lat, float $lon0, float $lat0): array
    {
        $l = deg2rad($lon - $lon0);
        $p = deg2rad($lat);
        $p0 = deg2rad($lat0);
        $x = cos($p) * sin($l);
        $y = cos($p0) * sin($p) - sin($p0) * cos($p) * cos($l);
        $cosc = sin($p0) * sin($p) + cos($p0) * cos($p) * cos($l);
        if ($cosc >= 0) {
            return [$x, $y, true];
        }
        $n = sqrt($x * $x + $y * $y) ?: 1.0;
        return [$x / $n, $y / $n, false];
    }

    private static function baseLayers(float $lon0, float $lat0): string
    {
        $c = self::SIZE / 2;
        $r = self::RADIUS;
        $out = '<defs><radialGradient id="globe-sea" cx="38%" cy="32%" r="75%"><stop offset="0" stop-color="#16324a"/><stop offset=".6" stop-color="#0d1a2b"/><stop offset="1" stop-color="#060a12"/></radialGradient>'
            . '<radialGradient id="globe-glow" r="50%"><stop offset=".86" stop-color="#54e6e7" stop-opacity="0"/><stop offset=".92" stop-color="#54e6e7" stop-opacity=".22"/><stop offset="1" stop-color="#54e6e7" stop-opacity="0"/></radialGradient></defs>'
            . sprintf('<circle cx="%d" cy="%d" r="%d" fill="url(#globe-glow)"/>', $c, $c, $c)
            . sprintf('<circle class="globe-sea" cx="%d" cy="%d" r="%d" fill="url(#globe-sea)"/>', $c, $c, $r);

        // Graticule : méridiens et parallèles tous les 30°.
        $grid = '';
        for ($lon = -180; $lon < 180; $lon += 30) {
            $grid .= self::polyline(array_map(static fn (int $lat): array => [$lon, $lat], range(-90, 90, 5)), $lon0, $lat0);
        }
        for ($lat = -60; $lat <= 60; $lat += 30) {
            $grid .= self::polyline(array_map(static fn (int $lon): array => [$lon, $lat], range(-180, 180, 5)), $lon0, $lat0);
        }
        $out .= '<g class="globe-grid">' . $grid . '</g>';

        // Terres émergées : points cachés ramenés sur le limbe pour garder des polygones fermés.
        $land = '';
        foreach (self::land() as $ring) {
            $d = '';
            $anyVisible = false;
            $lastX = $lastY = null;
            foreach ($ring as [$lon, $lat]) {
                [$x, $y, $visible] = self::project((float) $lon, (float) $lat, $lon0, $lat0);
                $anyVisible = $anyVisible || $visible;
                $px = round($c + $x * $r, 1);
                $py = round($c - $y * $r, 1);
                if ($lastX !== null && abs($px - $lastX) < 1.2 && abs($py - $lastY) < 1.2) {
                    continue;
                }
                $d .= ($d === '' ? 'M' : 'L') . $px . ' ' . $py;
                $lastX = $px;
                $lastY = $py;
            }
            if ($anyVisible && strlen($d) > 12) {
                $land .= '<path d="' . $d . 'Z"/>';
            }
        }
        $out .= '<g class="globe-land">' . $land . '</g>';
        $out .= sprintf('<circle class="globe-limb" cx="%d" cy="%d" r="%d"/>', $c, $c, $r);
        $out .= sprintf('<circle class="globe-scan" cx="%d" cy="%d" r="%d"/>', $c, $c, $r);
        return $out;
    }

    private static function polyline(array $points, float $lon0, float $lat0): string
    {
        $c = self::SIZE / 2;
        $segments = [];
        $current = '';
        foreach ($points as [$lon, $lat]) {
            [$x, $y, $visible] = self::project((float) $lon, (float) $lat, $lon0, $lat0);
            if (!$visible) {
                if ($current !== '') {
                    $segments[] = $current;
                }
                $current = '';
                continue;
            }
            $current .= ($current === '' ? 'M' : 'L') . round($c + $x * self::RADIUS, 1) . ' ' . round($c - $y * self::RADIUS, 1);
        }
        if ($current !== '') {
            $segments[] = $current;
        }
        return $segments ? '<path d="' . implode('', $segments) . '"/>' : '';
    }

    /** @return list<list<array{0:float,1:float}>> */
    private static function land(): array
    {
        static $rings = null;
        if ($rings === null) {
            $raw = file_get_contents(dirname(__DIR__) . '/Data/land.json');
            $rings = $raw === false ? [] : (json_decode($raw, true) ?: []);
        }
        return $rings;
    }

    private static function cached(string $key, callable $build): string
    {
        $dir = sys_get_temp_dir() . '/chronos-2046-cache';
        $file = $dir . '/globe-' . preg_replace('/[^a-z0-9.-]/i', '_', $key) . '.svgpart';
        if (is_file($file)) {
            $hit = file_get_contents($file);
            if ($hit !== false && $hit !== '') {
                return $hit;
            }
        }
        $svg = $build();
        if (is_dir($dir) || @mkdir($dir, 0700, true)) {
            // Écriture atomique : fichier temporaire puis renommage.
            $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (@file_put_contents($tmp, $svg) !== false && !@rename($tmp, $file)) {
                @unlink($tmp);
            }
        }
        return $svg;
    }
}
