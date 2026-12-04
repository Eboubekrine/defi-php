<?php
declare(strict_types=1);

namespace Chronos\Controllers;

use Chronos\Core\Response;
use Chronos\Repositories\MuseumRepository as Museum;
use Chronos\Services\Globe;
use Chronos\Services\Visitor;

/** Terre 2046 : globe calculé en PHP, région et époque choisies par simple lien (GET). */
final class EarthController extends Controller
{
    private const CONTINENTS = ['Afrique', 'Europe', 'Amériques', 'Asie', 'Océanie', 'Monde'];
    private const REGION_CONTINENT = ['afrique' => 'Afrique', 'europe' => 'Europe', 'ameriques' => 'Amériques', 'asie' => 'Asie', 'oceanie' => 'Océanie'];

    public function show(): Response
    {
        $this->visitor()->track(static fn (Visitor $v) => $v->completeMission('earth'));
        $earth = Museum::earth();
        $regions = array_column($earth['regions'], null, 'id');
        $regionId = $this->request->query('region', 'mauritanie');
        $region = $regions[$regionId] ?? $regions['mauritanie'];
        $era = $this->request->query('epoque') === '2046' ? '2046' : '2026';

        $roomFilter = $this->request->query('salle', 'toutes');
        $roomFilter = $roomFilter === 'toutes' || Museum::room($roomFilter) !== null ? $roomFilter : 'toutes';
        $maxYear = $this->request->query('annee') === '2026' ? 2026 : 2046;
        $filtered = array_values(array_filter(
            Museum::archives(),
            static fn (array $a): bool => ($roomFilter === 'toutes' || $a['room'] === $roomFilter) && $a['year'] <= $maxYear
        ));
        $groups = [];
        foreach (self::CONTINENTS as $continent) {
            $items = array_values(array_filter($filtered, static fn (array $a): bool => $a['continent'] === $continent));
            usort($items, static fn (array $x, array $y): int => $x['year'] <=> $y['year']);
            $groups[$continent] = $items;
        }

        $markers = array_map(static fn (array $a): array => [
            'id' => $a['id'], 'lat' => $a['lat'], 'lon' => $a['lon'], 'status' => $a['status'], 'title' => $a['year'] . ' · ' . $a['title'],
        ], $filtered);
        $counts = array_filter(array_map('count', $groups));
        $label = 'Globe terrestre centré sur ' . $region['label'] . '. ' . count($filtered) . ' archives affichées ('
            . implode(' ; ', array_map(static fn (string $c, int $n): string => $c . ' : ' . $n, array_keys($counts), $counts))
            . '). La liste sous le globe donne les mêmes informations.';

        $regionArchives = $region['id'] === 'mauritanie'
            ? array_filter(Museum::archives(), static fn (array $a): bool => $a['country'] === 'Mauritanie')
            : array_filter(Museum::archives(), static fn (array $a): bool => $a['continent'] === self::REGION_CONTINENT[$region['id']]);

        return $this->page('earth', 'Terre 2046', [
            'regions' => $earth['regions'],
            'region' => $region,
            'era' => $era,
            'eras' => $earth['eras'],
            'globe' => Globe::svg($region['rot'], $markers, $label),
            'groups' => $groups,
            'roomFilter' => $roomFilter,
            'maxYear' => $maxYear,
            'filteredCount' => count($filtered),
            'regionArchives' => array_values($regionArchives),
        ]);
    }
}
