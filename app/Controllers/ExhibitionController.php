<?php
declare(strict_types=1);

namespace Chronos\Controllers;

use Chronos\Core\HttpException;
use Chronos\Core\Response;
use Chronos\Core\Session;
use Chronos\Repositories\MuseumRepository as Museum;
use Chronos\Services\ChallengeEngine;
use Chronos\Services\Visitor;

/** Fiche d'exposition et défis de restauration (vérifiés côté serveur, solution jamais exposée). */
final class ExhibitionController extends Controller
{
    public function show(string $id): Response
    {
        $archive = Museum::archive($id) ?? throw new HttpException(404, 'Cette archive n’existe pas.');
        $this->visitor()->track(static fn (Visitor $v) => $v->viewExhibition($id));
        $room = Museum::room($archive['room']);
        $archives = Museum::archives();
        $index = Museum::archiveIndex($id);
        $challenges = Museum::challengesForArchive($id);
        $attempt = Session::pull('challenge');
        return $this->page('exhibition', $archive['title'], [
            'archive' => $archive,
            'room' => $room,
            'index' => $index,
            'nextArchive' => $archives[($index + 1) % count($archives)],
            'primary' => $challenges[0] ?? null,
            'bonus' => array_slice($challenges, 1),
            'attempt' => is_array($attempt) ? $attempt : null,
            'justRestored' => (bool) Session::pull('restored', false),
        ]);
    }

    public function submit(string $id): Response
    {
        $archive = Museum::archive($id) ?? throw new HttpException(404, 'Cette archive n’existe pas.');
        $challenge = Museum::challenge($this->request->input('challenge'));
        if ($challenge === null || $challenge['archiveId'] !== $archive['id']) {
            throw new HttpException(400, 'Ce défi ne correspond pas à cette exposition.');
        }
        $this->throttle('challenge');

        $answer = ChallengeEngine::answerFromForm($challenge, $this->request->post);
        $result = ChallengeEngine::evaluate($challenge, $answer);
        $visitor = $this->visitor();
        $primary = Museum::primaryChallenge($id);
        $isPrimary = $primary !== null && $primary['id'] === $challenge['id'];

        if ($result['valid']) {
            $visitor->recordChallenge($challenge, $result['correct']);
        }
        if ($result['correct']) {
            if ($isPrimary) {
                $wasRestored = $visitor->isRestored($id);
                $visitor->restoreArchive($id);
                if (!$wasRestored) {
                    Session::flash('restored', true);
                }
                $this->notice('Mémoire reconnectée. ' . $visitor->restoredCount() . '/' . count(Museum::archives()) . ' fragments restaurés.');
            } else {
                $visitor->completeMission('defi:' . $challenge['id']);
                $this->notice('Défi bonus réussi : il est inscrit dans votre passeport.');
            }
        }
        Session::flash('challenge', [
            'id' => $challenge['id'],
            'values' => ChallengeEngine::formValues($challenge, $answer),
            'result' => $result,
        ]);
        return $this->back('/exposition/' . $id, 'defi-' . $challenge['id']);
    }
}
