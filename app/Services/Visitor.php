<?php
declare(strict_types=1);

namespace Chronos\Services;

use Chronos\Core\Config;
use Chronos\Core\DatabaseUnavailable;
use Chronos\Core\Logger;
use Chronos\Core\Request;
use Chronos\Repositories\MuseumRepository;
use Chronos\Repositories\VisitorRepository;
use PDOException;
use Throwable;

/**
 * Visiteur anonyme courant et sa progression.
 *
 * - Identité : jeton aléatoire de 256 bits dans un cookie HttpOnly ; seule son empreinte SHA-256 est en base.
 * - Création paresseuse : aucune ligne n'est créée tant que le visiteur n'a rien fait (pas de compte, pas de traceur).
 * - Mode résilient : si PostgreSQL ne répond pas, la visite continue avec une progression vide et un bandeau
 *   d'information ; seules les actions qui enregistrent quelque chose sont refusées (503).
 */
final class Visitor
{
    private ?int $id = null;
    private ?string $token = null;
    private bool $offline = false;
    private bool $cookiePending = false;
    private array $restored = [];
    private array $rooms = [];
    private array $missions = [];
    private array $state = [];
    private ?array $capsule = null;
    private array $challenges = [];

    public function __construct(private readonly VisitorRepository $repository, private readonly Request $request)
    {
    }

    public function load(): void
    {
        $candidate = $this->request->cookie(self::cookieName());
        if ($candidate === null || !preg_match('/\A[a-f0-9]{64}\z/', $candidate)) {
            return;
        }
        $this->token = $candidate;
        try {
            $row = $this->repository->loadByTokenHash(hash('sha256', $candidate));
            if ($row === null) {
                return;
            }
            $this->id = $row['id'];
            $known = array_column(MuseumRepository::archives(), 'id');
            $this->restored = array_values(array_intersect($row['restored'], $known));
            $this->rooms = $row['rooms'];
            $this->missions = $row['missions'];
            $this->state = is_array($row['state']) ? $row['state'] : [];
            $this->capsule = $row['capsule'];
            $this->challenges = is_array($row['challenges']) ? $row['challenges'] : [];
            if ($row['stale']) {
                $this->repository->touch($this->id, self::retentionDays());
                $this->cookiePending = true;
            }
        } catch (DatabaseUnavailable | PDOException $e) {
            $this->goOffline($e);
        }
    }

    /** Bascule en mode résilient quand une autre couche (session, base) a constaté la panne. */
    public function markOffline(): void
    {
        $this->offline = true;
    }

    public function isOffline(): bool
    {
        return $this->offline;
    }

    public function exists(): bool
    {
        return $this->id !== null;
    }

    /** Identifiant en base, créé à la première action qui mérite d'être enregistrée. */
    public function ensureId(): int
    {
        if ($this->offline) {
            throw new DatabaseUnavailable('Visitor storage offline.');
        }
        if ($this->id === null) {
            $this->token ??= bin2hex(random_bytes(32));
            $this->id = $this->repository->create(hash('sha256', $this->token), self::retentionDays());
            $this->cookiePending = true;
        }
        return $this->id;
    }

    /** Clé anonyme de limitation de débit : le visiteur s'il existe, sinon l'adresse IP. */
    public function rateBucket(): string
    {
        return $this->id !== null ? 'visitor:' . $this->id : 'ip:' . $this->request->ip();
    }

    /** Cookie à envoyer (création ou prolongation glissante), null sinon. */
    public function cookieToSend(): ?array
    {
        if (!$this->cookiePending) {
            return null;
        }
        if ($this->token === null) {
            return [self::cookieName(), '', 1];
        }
        return [self::cookieName(), $this->token, time() + self::retentionDays() * 86400];
    }

    /* ----------------------------- Lecture ----------------------------- */

    public function restoredIds(): array
    {
        return $this->restored;
    }

    public function isRestored(string $archiveId): bool
    {
        return in_array($archiveId, $this->restored, true);
    }

    public function restoredCount(): int
    {
        return count($this->restored);
    }

    public function progressPercent(): int
    {
        return (int) round($this->restoredCount() / max(1, count(MuseumRepository::archives())) * 100);
    }

    /** @return array{0:int,1:int} archives restaurées / total de la salle */
    public function roomProgress(string $slug): array
    {
        $items = MuseumRepository::roomArchives($slug);
        $lit = count(array_filter($items, fn (array $a): bool => $this->isRestored($a['id'])));
        return [$lit, count($items)];
    }

    public function visitedRooms(): array
    {
        return $this->rooms;
    }

    public function missions(): array
    {
        return $this->missions;
    }

    public function hasMission(string $id): bool
    {
        return in_array($id, $this->missions, true);
    }

    public function state(string $key): ?array
    {
        $value = $this->state[$key] ?? null;
        return is_array($value) ? $value : null;
    }

    public function capsule(): ?array
    {
        return $this->capsule;
    }

    public function challengeStatus(string $challengeId): array
    {
        $status = $this->challenges[$challengeId] ?? null;
        return is_array($status) ? ['attempts' => (int) ($status['attempts'] ?? 0), 'solved' => (bool) ($status['solved'] ?? false)] : ['attempts' => 0, 'solved' => false];
    }

    public function solvedBonusCount(): int
    {
        return count(array_filter($this->missions, static fn (string $m): bool => str_starts_with($m, 'defi:')));
    }

    /* ----------------------------- Écriture ----------------------------- */

    public function restoreArchive(string $archiveId): void
    {
        if (!$this->isRestored($archiveId)) {
            $this->repository->restoreArchive($this->ensureId(), $archiveId);
            $this->restored[] = $archiveId;
        }
    }

    public function recordChallenge(array $challenge, bool $solved): void
    {
        $this->repository->recordChallenge($this->ensureId(), $challenge['id'], $challenge['archiveId'], $solved);
        $previous = $this->challengeStatus($challenge['id']);
        $this->challenges[$challenge['id']] = ['attempts' => $previous['attempts'] + 1, 'solved' => $previous['solved'] || $solved];
    }

    public function completeMission(string $missionId): void
    {
        if (!$this->hasMission($missionId)) {
            $this->repository->completeMission($this->ensureId(), $missionId);
            $this->missions[] = $missionId;
        }
    }

    public function saveState(string $key, array $value): void
    {
        $this->repository->saveState($this->ensureId(), $key, $value);
        $this->state[$key] = $value;
    }

    public function recordSimulation(string $type, array $allocations, array $results, string $engineVersion): void
    {
        $this->repository->recordSimulation($this->ensureId(), $type, $allocations, $results, $engineVersion);
    }

    public function saveCapsule(array $capsule): void
    {
        $this->repository->saveCapsule($this->ensureId(), $capsule);
        $this->capsule = $capsule + ['sealedAt' => gmdate('c')];
    }

    public function clearCapsule(): void
    {
        if ($this->id !== null) {
            $this->repository->clearCapsule($this->id);
        }
        $this->capsule = null;
    }

    /**
     * Suivi passif de la visite (salles vues, expositions consultées, étapes du parcours).
     * Une panne de base ne doit jamais empêcher l'affichage d'une page : l'erreur est journalisée puis ignorée.
     */
    public function track(callable $operation): void
    {
        if ($this->offline) {
            return;
        }
        try {
            $operation($this);
        } catch (DatabaseUnavailable | PDOException $e) {
            $this->goOffline($e);
        }
    }

    public function visitRoom(string $slug): void
    {
        if (!in_array($slug, $this->rooms, true)) {
            $this->repository->visitRoom($this->ensureId(), $slug);
            $this->rooms[] = $slug;
        }
    }

    public function viewExhibition(string $archiveId): void
    {
        // Une consultation seule ne crée pas d'identité : on ne compte que les visiteurs déjà connus.
        if ($this->id !== null) {
            $this->repository->viewExhibition($this->id, $archiveId);
        }
    }

    /** Réinitialisation complète : suppression en base et nouveau jeton (aucune donnée conservée). */
    public function forget(): void
    {
        if ($this->id !== null) {
            $this->repository->delete($this->id);
        }
        $this->id = null;
        $this->token = null;
        $this->cookiePending = true;
        $this->restored = $this->rooms = $this->missions = $this->state = $this->challenges = [];
        $this->capsule = null;
    }

    public static function cookieName(): string
    {
        return (string) Config::get('visitor.cookie', 'chronos_visitor');
    }

    private static function retentionDays(): int
    {
        return (int) Config::get('visitor.retention_days', 180);
    }

    private function goOffline(Throwable $e): void
    {
        if (!$this->offline) {
            Logger::warning('Visitor storage unavailable, continuing in resilient mode', ['type' => $e::class]);
        }
        $this->offline = true;
    }
}
