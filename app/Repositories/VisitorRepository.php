<?php
declare(strict_types=1);

namespace Chronos\Repositories;

use Chronos\Core\Database;

/**
 * Persistance de la progression anonyme. Toutes les requêtes sont préparées ; aucune valeur
 * fournie par un visiteur n'est concaténée dans le SQL.
 */
final class VisitorRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Charge en un seul aller-retour le visiteur et toute sa progression (latence Neon réduite).
     *
     * @return array{id:int, stale:bool, restored:list<string>, rooms:list<string>, missions:list<string>, state:array, capsule:?array, challenges:array}|null
     */
    public function loadByTokenHash(string $tokenHash): ?array
    {
        $row = $this->db->fetch(
            "WITH v AS (
                SELECT id, last_seen_at FROM visitors WHERE token_hash = :hash AND expires_at > now()
            )
            SELECT v.id,
                   (v.last_seen_at < now() - interval '1 hour') AS stale,
                   (SELECT COALESCE(json_agg(archive_id ORDER BY restored_at), '[]') FROM restored_archives WHERE visitor_id = v.id) AS restored,
                   (SELECT COALESCE(json_agg(room_slug ORDER BY visited_at), '[]') FROM visited_rooms WHERE visitor_id = v.id) AS rooms,
                   (SELECT COALESCE(json_agg(mission_id ORDER BY completed_at), '[]') FROM missions WHERE visitor_id = v.id) AS missions,
                   (SELECT COALESCE(json_object_agg(state_key, value), '{}') FROM visitor_state WHERE visitor_id = v.id) AS state,
                   (SELECT row_to_json(c) FROM (
                        SELECT problem, innovation, action, signature, sealed_at AS \"sealedAt\" FROM capsules WHERE visitor_id = v.id
                   ) c) AS capsule,
                   (SELECT COALESCE(json_object_agg(challenge_id, json_build_object('attempts', attempts, 'solved', solved_at IS NOT NULL)), '{}')
                      FROM challenge_results WHERE visitor_id = v.id) AS challenges
            FROM v",
            ['hash' => $tokenHash]
        );
        if ($row === null) {
            return null;
        }
        $decode = static fn (mixed $json, mixed $fallback): mixed => is_string($json) ? (json_decode($json, true) ?? $fallback) : $fallback;
        return [
            'id' => (int) $row['id'],
            'stale' => (bool) $row['stale'],
            'restored' => $decode($row['restored'], []),
            'rooms' => $decode($row['rooms'], []),
            'missions' => $decode($row['missions'], []),
            'state' => $decode($row['state'], []),
            'capsule' => $decode($row['capsule'], null),
            'challenges' => $decode($row['challenges'], []),
        ];
    }

    public function create(string $tokenHash, int $retentionDays): int
    {
        return (int) $this->db->fetchValue(
            'INSERT INTO visitors (token_hash, expires_at) VALUES (:hash, now() + make_interval(days => :days))
             ON CONFLICT (token_hash) DO UPDATE SET last_seen_at = now(), expires_at = EXCLUDED.expires_at
             RETURNING id',
            ['hash' => $tokenHash, 'days' => $retentionDays]
        );
    }

    /** Conservation glissante : 180 jours après la dernière visite. */
    public function touch(int $visitorId, int $retentionDays): void
    {
        $this->db->run(
            'UPDATE visitors SET last_seen_at = now(), expires_at = now() + make_interval(days => :days) WHERE id = :id',
            ['days' => $retentionDays, 'id' => $visitorId]
        );
    }

    public function restoreArchive(int $visitorId, string $archiveId): void
    {
        $this->db->run(
            'INSERT INTO restored_archives (visitor_id, archive_id) VALUES (:visitor, :archive) ON CONFLICT DO NOTHING',
            ['visitor' => $visitorId, 'archive' => $archiveId]
        );
    }

    public function recordChallenge(int $visitorId, string $challengeId, string $archiveId, bool $solved): void
    {
        $this->db->run(
            'INSERT INTO challenge_results (visitor_id, challenge_id, archive_id, attempts, solved_at)
             VALUES (:visitor, :challenge, :archive, 1, CASE WHEN :solved1 THEN now() END)
             ON CONFLICT (visitor_id, challenge_id) DO UPDATE SET
                attempts = challenge_results.attempts + 1,
                solved_at = COALESCE(challenge_results.solved_at, CASE WHEN :solved2 THEN now() END),
                updated_at = now()',
            ['visitor' => $visitorId, 'challenge' => $challengeId, 'archive' => $archiveId, 'solved1' => $solved, 'solved2' => $solved]
        );
    }

    public function visitRoom(int $visitorId, string $slug): void
    {
        $this->db->run(
            'INSERT INTO visited_rooms (visitor_id, room_slug) VALUES (:visitor, :room) ON CONFLICT DO NOTHING',
            ['visitor' => $visitorId, 'room' => $slug]
        );
    }

    public function viewExhibition(int $visitorId, string $archiveId): void
    {
        $this->db->run(
            'INSERT INTO viewed_exhibitions (visitor_id, archive_id) VALUES (:visitor, :archive)
             ON CONFLICT (visitor_id, archive_id) DO UPDATE SET last_viewed_at = now(), view_count = viewed_exhibitions.view_count + 1',
            ['visitor' => $visitorId, 'archive' => $archiveId]
        );
    }

    public function completeMission(int $visitorId, string $missionId): void
    {
        $this->db->run(
            'INSERT INTO missions (visitor_id, mission_id) VALUES (:visitor, :mission) ON CONFLICT DO NOTHING',
            ['visitor' => $visitorId, 'mission' => $missionId]
        );
    }

    public function saveState(int $visitorId, string $key, array $value): void
    {
        $this->db->run(
            'INSERT INTO visitor_state (visitor_id, state_key, value) VALUES (:visitor, :key, CAST(:value AS jsonb))
             ON CONFLICT (visitor_id, state_key) DO UPDATE SET value = EXCLUDED.value, updated_at = now()',
            ['visitor' => $visitorId, 'key' => $key, 'value' => self::json($value)]
        );
    }

    public function recordSimulation(int $visitorId, string $type, array $allocations, array $results, string $engineVersion): void
    {
        $this->db->run(
            'INSERT INTO simulations (visitor_id, simulation_type, allocations, results, engine_version)
             VALUES (:visitor, :type, CAST(:allocations AS jsonb), CAST(:results AS jsonb), :version)',
            ['visitor' => $visitorId, 'type' => $type, 'allocations' => self::json($allocations), 'results' => self::json($results), 'version' => $engineVersion]
        );
    }

    public function saveCapsule(int $visitorId, array $capsule): void
    {
        $this->db->run(
            'INSERT INTO capsules (visitor_id, problem, innovation, action, signature) VALUES (:visitor, :problem, :innovation, :action, :signature)
             ON CONFLICT (visitor_id) DO UPDATE SET problem = EXCLUDED.problem, innovation = EXCLUDED.innovation,
                action = EXCLUDED.action, signature = EXCLUDED.signature, sealed_at = now(), updated_at = now()',
            ['visitor' => $visitorId] + array_intersect_key($capsule, array_flip(['problem', 'innovation', 'action', 'signature']))
        );
    }

    public function clearCapsule(int $visitorId): void
    {
        $this->db->run('DELETE FROM capsules WHERE visitor_id = :visitor', ['visitor' => $visitorId]);
    }

    /** Suppression complète (droit à l'effacement) : les tables liées suivent par ON DELETE CASCADE. */
    public function delete(int $visitorId): void
    {
        $this->db->run('DELETE FROM visitors WHERE id = :visitor', ['visitor' => $visitorId]);
    }

    public function purgeExpired(): int
    {
        $count = $this->db->run('DELETE FROM visitors WHERE expires_at < now()')->rowCount();
        $this->db->run("DELETE FROM rate_limits WHERE window_started_at < now() - interval '1 day'");
        return $count;
    }

    private static function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
