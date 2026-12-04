<?php
declare(strict_types=1);

namespace Chronos\Repositories;

use Chronos\Core\Database;

/** Engagements publics des « bâtisseurs de demain », soumis à modération. */
final class ContributionRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /** @return list<array> contributions visibles publiquement (exemples éditoriaux et contributions approuvées) */
    public function published(int $limit = 60): array
    {
        return $this->db->fetchAll(
            "SELECT id, pseudonym, location, dream, action, status, created_at FROM contributions
             WHERE status IN ('seeded', 'approved') ORDER BY (status = 'seeded'), created_at DESC LIMIT :limit",
            ['limit' => $limit]
        );
    }

    public function create(?int $visitorId, array $data): int
    {
        return (int) $this->db->fetchValue(
            "INSERT INTO contributions (visitor_id, pseudonym, location, dream, action, status)
             VALUES (:visitor, :pseudonym, :location, :dream, :action, 'pending') RETURNING id",
            ['visitor' => $visitorId] + array_intersect_key($data, array_flip(['pseudonym', 'location', 'dream', 'action']))
        );
    }

    public function pendingForVisitor(int $visitorId): int
    {
        return (int) $this->db->fetchValue(
            "SELECT COUNT(*) FROM contributions WHERE visitor_id = :visitor AND status = 'pending'",
            ['visitor' => $visitorId]
        );
    }

    /** @return list<array> */
    public function byStatus(string $status, int $limit = 100): array
    {
        return $this->db->fetchAll(
            'SELECT id, pseudonym, location, dream, action, status, created_at, moderated_at FROM contributions
             WHERE status = :status ORDER BY created_at DESC LIMIT :limit',
            ['status' => $status, 'limit' => $limit]
        );
    }

    public function moderate(int $id, string $status): bool
    {
        return $this->db->run(
            "UPDATE contributions SET status = :status, moderated_at = now() WHERE id = :id AND status IN ('pending', 'approved', 'rejected')",
            ['status' => $status, 'id' => $id]
        )->rowCount() === 1;
    }

    /** Statistiques agrégées et anonymes pour l'administration. */
    public function stats(): array
    {
        return $this->db->fetch(
            "SELECT
                (SELECT COUNT(*) FROM visitors) AS visitors,
                (SELECT COUNT(*) FROM restored_archives) AS restorations,
                (SELECT COUNT(*) FROM challenge_results) AS challenges_tried,
                (SELECT COALESCE(SUM(attempts), 0) FROM challenge_results) AS attempts,
                (SELECT COUNT(*) FROM simulations) AS simulations,
                (SELECT COUNT(*) FROM capsules) AS capsules,
                (SELECT COUNT(*) FROM contributions WHERE status = 'pending') AS pending,
                (SELECT COUNT(*) FROM contributions WHERE status = 'approved') AS approved"
        ) ?? [];
    }

    /** @return list<array{archive_id:string, restorations:int}> */
    public function topArchives(int $limit = 5): array
    {
        return $this->db->fetchAll(
            'SELECT archive_id, COUNT(*) AS restorations FROM restored_archives GROUP BY archive_id ORDER BY restorations DESC, archive_id LIMIT :limit',
            ['limit' => $limit]
        );
    }
}
