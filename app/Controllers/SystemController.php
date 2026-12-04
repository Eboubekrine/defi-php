<?php
declare(strict_types=1);

namespace Chronos\Controllers;

use Chronos\Core\Config;
use Chronos\Core\Response;
use Chronos\Repositories\MuseumRepository as Museum;
use Throwable;

/** Points d'accès techniques, sans session ni cookie. */
final class SystemController extends Controller
{
    /** Contrôle de santé : n'expose aucune information sensible. */
    public function health(): Response
    {
        $started = microtime(true);
        $database = 'ok';
        try {
            $this->app->db->fetchValue('SELECT 1');
        } catch (Throwable) {
            $database = 'unavailable';
        }
        $body = json_encode([
            'status' => $database === 'ok' ? 'ok' : 'degraded',
            'database' => $database,
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
        ], JSON_UNESCAPED_SLASHES);
        return Response::text((string) $body, $database === 'ok' ? 200 : 503, 'application/json');
    }

    public function robots(): Response
    {
        $base = $this->baseUrl();
        return Response::text("User-agent: *\nDisallow: /administration\nSitemap: {$base}/sitemap.xml\n")
            ->withHeader('Cache-Control', 'public, max-age=86400');
    }

    public function sitemap(): Response
    {
        $base = $this->baseUrl();
        $paths = array_filter($this->app->router->staticGetPaths(), static fn (string $p): bool => !in_array($p, ['/administration', '/sante', '/robots.txt', '/sitemap.xml'], true));
        foreach (Museum::rooms() as $room) {
            $paths[] = '/salles/' . $room['slug'];
        }
        foreach (Museum::archives() as $archive) {
            $paths[] = '/exposition/' . $archive['id'];
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($paths as $path) {
            $xml .= '<url><loc>' . e($base . $path) . '</loc></url>';
        }
        return Response::text($xml . '</urlset>', 200, 'application/xml')->withHeader('Cache-Control', 'public, max-age=86400');
    }

    private function baseUrl(): string
    {
        $configured = (string) Config::get('url', '');
        if ($configured !== '') {
            return $configured;
        }
        $host = preg_match('/\A[a-z0-9.-]+(:\d+)?\z/', $this->request->host()) ? $this->request->host() : 'localhost';
        return ($this->request->isSecure() ? 'https://' : 'http://') . $host;
    }
}
