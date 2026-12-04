<?php
declare(strict_types=1);

namespace Chronos\Core;

/** Réponse HTTP : statut, en-têtes, corps. Les en-têtes de sécurité sont ajoutés à l'envoi. */
final class Response
{
    private array $headers = [];

    public function __construct(private string $body = '', private int $status = 200)
    {
        $this->headers['Content-Type'] = 'text/html; charset=UTF-8';
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status);
    }

    public static function redirect(string $location, int $status = 303): self
    {
        $response = new self('', $status);
        $response->headers['Location'] = $location;
        return $response;
    }

    public static function text(string $body, int $status = 200, string $type = 'text/plain'): self
    {
        $response = new self($body, $status);
        $response->headers['Content-Type'] = $type . '; charset=UTF-8';
        return $response;
    }

    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = str_replace(["\r", "\n"], '', $value);
        return $this;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function header(string $name): ?string
    {
        return $this->headers[$name] ?? null;
    }

    public function send(bool $secure): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            foreach (self::securityHeaders($secure) + $this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }
        echo $this->body;
    }

    /**
     * CSP stricte : aucun script ne peut s'exécuter (script-src 'none'). Les styles en ligne restent permis
     * pour les variables CSS de couleur des salles (attribut style="--accent:…").
     */
    public static function securityHeaders(bool $secure): array
    {
        $headers = [
            'Content-Security-Policy' => "default-src 'self'; script-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'none'; object-src 'none'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cache-Control' => 'no-store, private',
        ];
        if ($secure) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }
        return $headers;
    }
}
