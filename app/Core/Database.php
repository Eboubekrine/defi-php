<?php
declare(strict_types=1);

namespace Chronos\Core;

use InvalidArgumentException;
use PDO;
use PDOException;
use PDOStatement;
use Throwable;

/**
 * Accès PostgreSQL (Neon) via PDO pdo_pgsql.
 *
 * - Connexion paresseuse : aucune connexion tant qu'aucune requête n'est nécessaire.
 * - Réveil de Neon : la connexion est retentée avec un délai exponentiel et une gigue quand l'erreur
 *   est transitoire (base suspendue, connexion coupée, trop de connexions).
 * - Une requête interrompue par une coupure est rejouée une fois sur une nouvelle connexion,
 *   uniquement hors transaction (aucune écriture partielle ne peut être rejouée deux fois).
 * - Requêtes préparées natives uniquement (ATTR_EMULATE_PREPARES = false) : protection contre l'injection SQL.
 */
final class Database
{
    private ?PDO $pdo = null;

    /** Échec de connexion mémorisé pour la requête en cours : on ne repaie pas les délais de reprise à chaque appel. */
    private ?DatabaseUnavailable $failure = null;

    /** @param array{url:?string,connect_timeout?:int,retries?:int,retry_base_ms?:int,application_name?:string} $config */
    public function __construct(private readonly array $config)
    {
    }

    /**
     * Convertit une URL Neon (postgresql://user:pass@host/db?sslmode=require) en DSN PDO.
     *
     * @return array{dsn:string,user:string,password:string}
     */
    public static function parseUrl(string $url, array $extra = []): array
    {
        $parts = parse_url($url);
        if ($parts === false || !in_array($parts['scheme'] ?? '', ['postgres', 'postgresql'], true) || empty($parts['host'])) {
            throw new InvalidArgumentException('DATABASE_URL must be a postgresql:// URL with a host.');
        }
        $database = ltrim(rawurldecode($parts['path'] ?? ''), '/');
        if ($database === '') {
            throw new InvalidArgumentException('DATABASE_URL must include a database name.');
        }
        $params = [
            'host' => rawurldecode($parts['host']),
            'port' => (string) ($parts['port'] ?? 5432),
            'dbname' => $database,
        ];
        $query = [];
        parse_str($parts['query'] ?? '', $query);
        $allowed = ['sslmode', 'sslrootcert', 'channel_binding', 'options', 'connect_timeout', 'application_name', 'target_session_attrs'];
        foreach ($allowed as $key) {
            if (isset($query[$key]) && is_string($query[$key]) && $query[$key] !== '') {
                $params[$key] = $query[$key];
            }
        }
        foreach ($extra as $key => $value) {
            if ($value !== null && $value !== '' && !isset($params[$key])) {
                $params[$key] = (string) $value;
            }
        }
        // TLS par défaut pour tout hôte distant ; une valeur explicite de l'URL est respectée
        // (ex. réseau interne de l'hébergeur), avec un avertissement si elle est plus faible.
        if (!isset($params['sslmode'])) {
            $params['sslmode'] = self::isLocalHost($params['host']) ? 'disable' : 'require';
        } elseif (!self::isLocalHost($params['host']) && in_array($params['sslmode'], ['disable', 'allow'], true)) {
            Logger::warning('DATABASE_URL disables TLS for a remote host', ['sslmode' => $params['sslmode']]);
        }
        $dsn = 'pgsql:' . implode(';', array_map(
            static fn (string $key, string $value): string => $key . '=' . self::quoteDsnValue($value),
            array_keys($params),
            $params
        ));
        return [
            'dsn' => $dsn,
            'user' => rawurldecode((string) ($parts['user'] ?? '')),
            'password' => rawurldecode((string) ($parts['pass'] ?? '')),
        ];
    }

    public function pdo(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }
        if ($this->failure !== null) {
            throw $this->failure;
        }
        try {
            return $this->pdo = $this->connect();
        } catch (DatabaseUnavailable $e) {
            $this->failure = $e;
            throw $e;
        }
    }

    /** Vrai si la base a été jugée injoignable pendant cette requête (mode résilient). */
    public function isDown(): bool
    {
        return $this->failure !== null;
    }

    public function isConnected(): bool
    {
        return $this->pdo !== null;
    }

    /** Exécute une requête préparée et rejoue une fois en cas de coupure transitoire hors transaction. */
    public function run(string $sql, array $params = []): PDOStatement
    {
        try {
            return $this->execute($sql, $params);
        } catch (PDOException $e) {
            if (!self::isTransient($e) || ($this->pdo !== null && $this->pdo->inTransaction())) {
                throw $e;
            }
            Logger::warning('Database query interrupted, reconnecting', ['sqlstate' => (string) $e->getCode()]);
            $this->pdo = null;
            return $this->execute($sql, $params);
        }
    }

    public function fetch(string $sql, array $params = []): ?array
    {
        $row = $this->run($sql, $params)->fetch();
        return is_array($row) ? $row : null;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll();
    }

    public function fetchValue(string $sql, array $params = []): mixed
    {
        $value = $this->run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    /**
     * Exécute $operation dans une transaction. Une coupure avant le COMMIT relance toute la transaction
     * une fois (rien n'a été validé, donc rien n'est appliqué deux fois).
     */
    public function transaction(callable $operation): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            $pdo = $this->pdo();
            if ($pdo->inTransaction()) {
                return $operation($this);
            }
            try {
                $pdo->beginTransaction();
                $result = $operation($this);
                $pdo->commit();
                return $result;
            } catch (Throwable $e) {
                try {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                } catch (Throwable) {
                    // connexion déjà perdue : rien à annuler côté client
                }
                if ($attempt === 1 && $e instanceof PDOException && self::isTransient($e)) {
                    $this->pdo = null;
                    continue;
                }
                throw $e;
            }
        }
    }

    public static function isTransient(PDOException $e): bool
    {
        $state = (string) ($e->errorInfo[0] ?? $e->getCode());
        if (str_starts_with($state, '08') || in_array($state, ['57P01', '57P02', '57P03', '53300', '53400'], true)) {
            return true;
        }
        $message = strtolower($e->getMessage());
        foreach ([
            'server closed the connection', 'no connection to the server', 'could not connect', 'connection refused',
            'timeout expired', 'terminating connection', 'ssl syscall error', 'ssl connection has been closed',
            "couldn't connect to compute node", 'compute node', 'endpoint is disabled', 'connection reset',
            'could not translate host name', 'network is unreachable',
        ] as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }
        return false;
    }

    private function execute(string $sql, array $params): PDOStatement
    {
        $statement = $this->pdo()->prepare($sql);
        foreach ($params as $name => $value) {
            $key = is_int($name) ? $name + 1 : ':' . ltrim((string) $name, ':');
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                is_bool($value) => PDO::PARAM_BOOL,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $statement->bindValue($key, $value, $type);
        }
        $statement->execute();
        return $statement;
    }

    private function connect(): PDO
    {
        $url = $this->config['url'] ?? null;
        if (!is_string($url) || $url === '') {
            throw new DatabaseUnavailable('DATABASE_URL is not configured.');
        }
        if (!extension_loaded('pdo_pgsql')) {
            throw new DatabaseUnavailable('The pdo_pgsql extension is not installed.');
        }
        try {
            $target = self::parseUrl($url, [
                'connect_timeout' => (string) ($this->config['connect_timeout'] ?? 10),
                'application_name' => $this->config['application_name'] ?? null,
            ]);
        } catch (InvalidArgumentException $e) {
            throw new DatabaseUnavailable('DATABASE_URL is invalid.', 0, $e);
        }

        $attempts = max(1, (int) ($this->config['retries'] ?? 4));
        $base = max(50, (int) ($this->config['retry_base_ms'] ?? 300));
        $last = null;
        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $pdo = new PDO($target['dsn'], $target['user'], $target['password'], [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_STRINGIFY_FETCHES => false,
                    PDO::ATTR_PERSISTENT => false,
                ]);
                $pdo->exec("SET TIME ZONE 'UTC'");
                $pdo->exec('SET statement_timeout = 15000');
                if ($attempt > 1) {
                    Logger::info('Database connected after retry', ['attempt' => $attempt]);
                }
                return $pdo;
            } catch (PDOException $e) {
                $last = $e;
                if (!self::isTransient($e) || $attempt === $attempts) {
                    break;
                }
                // 300 ms, 600 ms, 1,2 s… + gigue : laisse à Neon le temps de redémarrer le calcul.
                $delay = $base * (2 ** ($attempt - 1)) + random_int(0, 150);
                Logger::warning('Database connection failed, retrying', ['attempt' => $attempt, 'delay_ms' => $delay, 'sqlstate' => (string) $e->getCode()]);
                usleep($delay * 1000);
            }
        }
        throw new DatabaseUnavailable('Database connection failed.', 0, $last);
    }

    private static function isLocalHost(string $host): bool
    {
        return in_array($host, ['localhost', '127.0.0.1', '::1', 'db', 'postgres'], true);
    }

    private static function quoteDsnValue(string $value): string
    {
        if ($value !== '' && !preg_match('/[\s;=\'\\\\]/', $value)) {
            return $value;
        }
        return "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $value) . "'";
    }
}
