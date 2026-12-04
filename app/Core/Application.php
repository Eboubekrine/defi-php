<?php
declare(strict_types=1);

namespace Chronos\Core;

use Chronos\Repositories\VisitorRepository;
use Chronos\Services\Visitor;
use ErrorException;
use PDOException;
use Throwable;

/**
 * Noyau : configuration, routage, session, visiteur, contrôleur, gestion centralisée des erreurs.
 */
final class Application
{
    private static ?self $instance = null;

    public readonly Database $db;
    public readonly Router $router;
    private ?Visitor $visitor = null;
    private ?Request $request = null;

    private function __construct(public readonly string $root)
    {
        Env::load($root . '/.env');
        Config::set(require $root . '/config/app.php');
        date_default_timezone_set('UTC');
        mb_internal_encoding('UTF-8');
        ini_set('display_errors', Config::get('debug') ? '1' : '0');
        ini_set('log_errors', '1');
        error_reporting(E_ALL);
        set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
        View::setDirectory($root . '/app/Views');
        $this->db = new Database((array) Config::get('database'));
        $this->router = new Router();
        (require $root . '/config/routes.php')($this->router);
    }

    public static function boot(string $root): self
    {
        return self::$instance ??= new self($root);
    }

    public static function get(): self
    {
        return self::$instance ?? throw new \LogicException('Application not booted.');
    }

    public function visitor(): Visitor
    {
        return $this->visitor ?? throw new \LogicException('Visitor not loaded.');
    }

    public function request(): Request
    {
        return $this->request ?? throw new \LogicException('No current request.');
    }

    public function handle(Request $request): Response
    {
        $this->request = $request;
        try {
            $match = $this->router->match($request->method, $request->path);
            if ($match['status'] === 405) {
                throw new HttpException(405, 'Méthode non autorisée pour cette adresse.', ['Allow' => implode(', ', $match['allow'])]);
            }
            [$class, $method] = $match['handler'] ?? [\Chronos\Controllers\MuseumController::class, 'notFound'];
            $stateless = $class === \Chronos\Controllers\SystemController::class;
            if (!$stateless) {
                $this->startVisit($request);
            }
            if ($request->isPost()) {
                $this->guardPost($request);
            }
            $controller = new $class($this, $request);
            $response = $controller->$method(...array_values($match['params'] ?? []));
            if ($match['status'] === 404) {
                $response = Response::html($response->body(), 404);
            }
            return $this->finish($response);
        } catch (HttpException $e) {
            return $this->finish($this->errorPage($e->status, $e->getMessage(), $e->headers));
        } catch (DatabaseUnavailable | PDOException $e) {
            Logger::exception($e, 'Database unavailable during request');
            return $this->finish($this->unavailablePage($request));
        } catch (Throwable $e) {
            Logger::exception($e);
            $message = Config::get('debug') ? $e::class . ' : ' . $e->getMessage() : 'Une erreur inattendue est survenue. Elle a été enregistrée.';
            return $this->finish($this->errorPage(500, $message));
        }
    }

    private function startVisit(Request $request): void
    {
        if ($this->visitor !== null) {
            return;
        }
        Session::start($this->db, $request);
        $this->visitor = new Visitor(new VisitorRepository($this->db), $request);
        $this->visitor->load();
        if ($this->db->isDown() || !Session::storageAvailable()) {
            $this->visitor->markOffline();
        }
        View::share('visitor', $this->visitor);
        View::share('currentPath', $request->path);
        // Purge périodique et légère des données expirées (aucune tâche planifiée requise sur l'offre gratuite).
        if (!$this->visitor->isOffline() && random_int(1, 500) === 1) {
            try {
                (new VisitorRepository($this->db))->purgeExpired();
            } catch (Throwable $e) {
                Logger::warning('Purge skipped', ['type' => $e::class]);
            }
        }
    }

    private function guardPost(Request $request): void
    {
        if ($request->contentLength() > (int) Config::get('security.max_post_bytes', 16384)) {
            throw new HttpException(413, 'Soumission trop volumineuse.');
        }
        if (!Session::storageAvailable() || ($this->visitor !== null && $this->visitor->isOffline())) {
            throw new DatabaseUnavailable('Persistent storage offline for POST.');
        }
        if (!Csrf::valid($request)) {
            throw new HttpException(403, 'Requête refusée : le jeton de sécurité est absent, invalide ou expiré. Rechargez la page puis réessayez.');
        }
    }

    private function finish(Response $response): Response
    {
        $cookie = $this->visitor?->cookieToSend();
        if ($cookie !== null && !headers_sent() && PHP_SAPI !== 'cli') {
            setcookie($cookie[0], $cookie[1], [
                'expires' => $cookie[2], 'path' => '/', 'secure' => $this->request?->isSecure() ?? false,
                'httponly' => true, 'samesite' => 'Lax',
            ]);
        }
        return $response;
    }

    public function errorPage(int $status, string $message, array $headers = []): Response
    {
        try {
            $titles = [400 => 'Requête invalide', 403 => 'Accès refusé', 404 => 'Archive introuvable', 405 => 'Méthode non autorisée', 413 => 'Soumission trop volumineuse', 429 => 'Trop de requêtes', 500 => 'Anomalie temporelle'];
            $body = View::page('error', ['title' => $titles[$status] ?? 'Erreur', 'status' => $status, 'message' => $message]);
        } catch (Throwable $e) {
            Logger::exception($e, 'Error page rendering failed');
            $body = '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Erreur · CHRONOS 2046</title><h1>Erreur ' . $status . '</h1><p>' . e($message) . '</p><p><a href="/musee">Retour au hall</a></p></html>';
        }
        $response = Response::html($body, $status);
        foreach ($headers as $name => $value) {
            $response->withHeader($name, (string) $value);
        }
        return $response;
    }

    /** 503 : la page se recharge seule (balise meta, sans JavaScript) vers une page GET sûre. */
    private function unavailablePage(Request $request): Response
    {
        $retry = $request->isPost() ? safe_path($request->input('_return'), '/musee') : $request->path;
        try {
            $body = View::page('unavailable', ['title' => 'Signal temporairement indisponible', 'retry' => $retry], ['refresh' => '10;url=' . $retry, 'noindex' => true]);
        } catch (Throwable) {
            $body = '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Indisponible · CHRONOS 2046</title><h1>Signal temporairement indisponible.</h1><p><a href="/musee">Réessayer</a></p></html>';
        }
        return Response::html($body, 503)->withHeader('Retry-After', '10');
    }
}
