<?php
declare(strict_types=1);

namespace Chronos\Controllers;

use Chronos\Core\HttpException;
use Chronos\Core\Response;
use Chronos\Repositories\MuseumRepository as Museum;
use Chronos\Services\Visitor;

/** Pages éditoriales du musée : contenu fixe, progression du visiteur en surimpression. */
final class MuseumController extends Controller
{
    public function intro(): Response
    {
        return $this->page('intro', 'Introduction', [], ['intro' => true]);
    }

    public function hall(): Response
    {
        $this->visitor()->track(static fn (Visitor $v) => $v->completeMission('intro'));
        $next = null;
        foreach (Museum::archives() as $archive) {
            if (!$this->visitor()->isRestored($archive['id'])) {
                $next = $archive;
                break;
            }
        }
        return $this->page('hall', 'Hall du musée', ['next' => $next]);
    }

    public function room(string $slug): Response
    {
        $room = Museum::room($slug) ?? throw new HttpException(404, 'Cette salle n’existe pas dans les archives de 2046.');
        $this->visitor()->track(static fn (Visitor $v) => $v->visitRoom($slug));
        $rooms = Museum::rooms();
        $index = Museum::roomIndex($slug);
        $items = Museum::roomArchives($slug);
        return $this->page('room', 'Salle ' . $room['name'], [
            'room' => $room,
            'index' => $index,
            'historic' => array_values(array_filter($items, static fn (array $a): bool => $a['status'] === 'historique')),
            'future' => array_values(array_filter($items, static fn (array $a): bool => $a['status'] === 'fiction')),
            'prev' => $rooms[($index + count($rooms) - 1) % count($rooms)],
            'next' => $rooms[($index + 1) % count($rooms)],
        ]);
    }

    public function timeline(): Response
    {
        $this->visitor()->track(static fn (Visitor $v) => $v->completeMission('timeline'));
        $room = $this->request->query('salle', 'toutes');
        $nature = $this->request->query('nature', 'tout');
        if ($room !== 'toutes' && Museum::room($room) === null) {
            $room = 'toutes';
        }
        if (!in_array($nature, ['tout', 'historique', 'fiction'], true)) {
            $nature = 'tout';
        }
        $items = array_values(array_filter(
            Museum::archivesByYear(),
            static fn (array $a): bool => ($room === 'toutes' || $a['room'] === $room) && ($nature === 'tout' || $a['status'] === $nature)
        ));
        return $this->page('timeline', 'Flux temporel', ['items' => $items, 'room' => $room, 'nature' => $nature]);
    }

    public function humans(): Response
    {
        $this->visitor()->track(static fn (Visitor $v) => $v->completeMission('humans'));
        return $this->page('humans', 'Archives humaines');
    }

    public function epilogue(): Response
    {
        return $this->page('final', 'Épilogue');
    }

    public function catalogue(): Response
    {
        $q = text_limit(trim($this->request->query('q')), 80);
        $status = $this->request->query('status', 'tous');
        $room = $this->request->query('room', 'toutes');
        $sort = $this->request->query('sort', 'annee');
        $status = in_array($status, ['tous', 'historique', 'fiction'], true) ? $status : 'tous';
        $room = $room === 'toutes' || Museum::room($room) !== null ? $room : 'toutes';
        $sort = in_array($sort, ['annee', 'salle', 'statut'], true) ? $sort : 'annee';

        $needle = self::fold($q);
        $shown = array_values(array_filter(Museum::archives(), static function (array $a) use ($needle, $status, $room): bool {
            $hay = self::fold($a['title'] . ' ' . $a['place'] . ' ' . $a['country'] . ' ' . $a['summary']);
            return ($status === 'tous' || $a['status'] === $status)
                && ($room === 'toutes' || $a['room'] === $room)
                && ($needle === '' || str_contains($hay, $needle));
        }));
        usort($shown, static fn (array $a, array $b): int => match ($sort) {
            'salle' => [Museum::roomIndex($a['room']), $a['year']] <=> [Museum::roomIndex($b['room']), $b['year']],
            'statut' => [$a['status'], $a['year']] <=> [$b['status'], $b['year']],
            default => $a['year'] <=> $b['year'],
        });
        return $this->page('catalogue', 'Catalogue des expositions', compact('q', 'status', 'room', 'sort', 'shown'));
    }

    public function nouakchott(): Response
    {
        return $this->page('nouakchott', 'Nouakchott 2046', ['data' => Museum::nouakchott()]);
    }

    public function notFound(): Response
    {
        return Response::html($this->app->errorPage(404, 'Le signal s’est perdu entre 2026 et 2046. Revenez au hall pour reprendre votre exploration.')->body(), 404);
    }

    /** Minuscules sans accents, pour une recherche tolérante. */
    private static function fold(string $text): string
    {
        $text = mb_strtolower($text);
        return strtr($text, ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe', '’' => "'"]);
    }
}
