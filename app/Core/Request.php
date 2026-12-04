<?php
declare(strict_types=1);

namespace Chronos\Core;

/** Requête HTTP immuable, construite depuis les superglobales. */
final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $post,
        public readonly array $cookies,
        public readonly array $server,
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? rawurldecode($path) : '/';
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        return new self(
            strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')),
            $path === '' ? '/' : $path,
            $_GET,
            $_POST,
            $_COOKIE,
            $_SERVER,
        );
    }

    /** Valeur scalaire de la query string (les tableaux injectés sont ignorés). */
    public function query(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;
        return is_string($value) ? $value : $default;
    }

    /** Valeur scalaire du corps POST. */
    public function input(string $key, string $default = ''): string
    {
        $value = $this->post[$key] ?? $default;
        return is_string($value) ? $value : $default;
    }

    /** Tableau associatif chaîne => chaîne du corps POST (ex. verdict[s-1]=fait). */
    public function inputMap(string $key): array
    {
        $value = $this->post[$key] ?? [];
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $k => $v) {
            if (is_string($k) && is_string($v)) {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    public function cookie(string $name): ?string
    {
        $value = $this->cookies[$name] ?? null;
        return is_string($value) ? $value : null;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isSecure(): bool
    {
        if (!empty($this->server['HTTPS']) && $this->server['HTTPS'] !== 'off') {
            return true;
        }
        if (Config::get('trust_proxy')) {
            return strtolower((string) ($this->server['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        }
        return false;
    }

    /**
     * Adresse IP du client. Derrière UN proxy de confiance, seule la DERNIÈRE entrée de X-Forwarded-For
     * est fiable (ajoutée par le proxy) : les précédentes peuvent être forgées par le client.
     */
    public function ip(): string
    {
        if (Config::get('trust_proxy')) {
            $forwarded = explode(',', (string) ($this->server['HTTP_X_FORWARDED_FOR'] ?? ''));
            $last = trim((string) end($forwarded));
            if (filter_var($last, FILTER_VALIDATE_IP)) {
                return $last;
            }
        }
        return (string) ($this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    public function host(): string
    {
        return strtolower((string) ($this->server['HTTP_HOST'] ?? ''));
    }

    public function header(string $name): string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return (string) ($this->server[$key] ?? '');
    }

    public function contentLength(): int
    {
        return (int) ($this->server['CONTENT_LENGTH'] ?? 0);
    }
}
