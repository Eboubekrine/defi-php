<?php
declare(strict_types=1);

namespace Chronos\Repositories;

use Chronos\Core\Database;

/**
 * Limitation de débit à fenêtre fixe, atomique (une seule requête INSERT … ON CONFLICT … RETURNING).
 * Le « seau » est une empreinte : ni l'adresse IP ni le jeton ne sont stockés en clair.
 */
final class RateLimiter
{
    public function __construct(private readonly Database $db)
    {
    }

    public function hit(string $bucket, string $action, int $maximum, int $windowSeconds): bool
    {
        $count = (int) $this->db->fetchValue(
            'INSERT INTO rate_limits (bucket, action_key, window_started_at, request_count) VALUES (:bucket, :action, now(), 1)
             ON CONFLICT (bucket, action_key) DO UPDATE SET
                request_count = CASE WHEN rate_limits.window_started_at < now() - make_interval(secs => :w1) THEN 1 ELSE rate_limits.request_count + 1 END,
                window_started_at = CASE WHEN rate_limits.window_started_at < now() - make_interval(secs => :w2) THEN now() ELSE rate_limits.window_started_at END
             RETURNING request_count',
            ['bucket' => hash('sha256', $bucket), 'action' => $action, 'w1' => $windowSeconds, 'w2' => $windowSeconds]
        );
        return $count <= $maximum;
    }
}
