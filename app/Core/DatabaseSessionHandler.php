<?php
declare(strict_types=1);

namespace Chronos\Core;

use SessionHandlerInterface;
use SessionUpdateTimestampHandlerInterface;
use Throwable;

/**
 * Sessions PHP persistées dans PostgreSQL.
 *
 * - Compatible avec plusieurs instances (aucun disque partagé requis) et avec le mode strict de PHP.
 * - L'identifiant de session n'est jamais stocké en clair : seule son empreinte SHA-256 est en base.
 * - Si la base est momentanément indisponible, la session est vide plutôt que de bloquer la visite :
 *   les pages publiques restent consultables (mode « musée résilient »).
 */
final class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private bool $available = true;

    public function __construct(private readonly Database $database, private readonly int $lifetime)
    {
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        try {
            $payload = $this->database->fetchValue(
                "SELECT payload FROM sessions WHERE id_hash = :id AND updated_at > now() - make_interval(secs => :lifetime)",
                ['id' => self::hash($id), 'lifetime' => $this->lifetime]
            );
            return is_string($payload) ? $payload : '';
        } catch (Throwable $e) {
            $this->unavailable($e);
            return '';
        }
    }

    public function write(string $id, string $data): bool
    {
        if (!$this->available) {
            return true;
        }
        try {
            $this->database->run(
                'INSERT INTO sessions (id_hash, payload, updated_at) VALUES (:id, :payload, now())
                 ON CONFLICT (id_hash) DO UPDATE SET payload = EXCLUDED.payload, updated_at = now()',
                ['id' => self::hash($id), 'payload' => $data]
            );
        } catch (Throwable $e) {
            $this->unavailable($e);
        }
        return true;
    }

    public function destroy(string $id): bool
    {
        try {
            $this->database->run('DELETE FROM sessions WHERE id_hash = :id', ['id' => self::hash($id)]);
        } catch (Throwable $e) {
            $this->unavailable($e);
        }
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            return $this->database->run(
                'DELETE FROM sessions WHERE updated_at < now() - make_interval(secs => :lifetime)',
                ['lifetime' => $max_lifetime]
            )->rowCount();
        } catch (Throwable $e) {
            $this->unavailable($e);
            return 0;
        }
    }

    /** Mode strict : un identifiant inconnu fourni par le client est refusé et remplacé. */
    public function validateId(string $id): bool
    {
        if (!$this->available) {
            return false;
        }
        try {
            return $this->database->fetchValue(
                "SELECT 1 FROM sessions WHERE id_hash = :id AND updated_at > now() - make_interval(secs => :lifetime)",
                ['id' => self::hash($id), 'lifetime' => $this->lifetime]
            ) !== null;
        } catch (Throwable $e) {
            $this->unavailable($e);
            return false;
        }
    }

    /** Session inchangée : on ne rafraîchit l'horodatage qu'une fois par minute pour limiter les écritures. */
    public function updateTimestamp(string $id, string $data): bool
    {
        if (!$this->available) {
            return true;
        }
        try {
            $this->database->run(
                "UPDATE sessions SET updated_at = now() WHERE id_hash = :id AND updated_at < now() - interval '60 seconds'",
                ['id' => self::hash($id)]
            );
        } catch (Throwable $e) {
            $this->unavailable($e);
        }
        return true;
    }

    private static function hash(string $id): string
    {
        return hash('sha256', $id);
    }

    private function unavailable(Throwable $e): void
    {
        if ($this->available) {
            Logger::warning('Session storage unavailable', ['type' => $e::class]);
        }
        $this->available = false;
    }
}
