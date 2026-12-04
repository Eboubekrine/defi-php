<?php
declare(strict_types=1);

namespace Chronos\Controllers;

use Chronos\Core\Config;
use Chronos\Core\HttpException;
use Chronos\Core\Logger;
use Chronos\Core\Response;
use Chronos\Core\Session;
use Chronos\Repositories\ContributionRepository;
use Chronos\Repositories\MuseumRepository as Museum;
use Chronos\Repositories\RateLimiter;

/**
 * Modération des contributions. Mot de passe unique dont seule l'empreinte (password_hash) est configurée ;
 * session régénérée à la connexion, expiration après inactivité, tentatives limitées par adresse IP.
 */
final class AdminController extends Controller
{
    public function dashboard(): Response
    {
        $hash = (string) Config::get('admin.password_hash', '');
        if ($hash === '') {
            return $this->page('admin', 'Administration', ['enabled' => false, 'authenticated' => false], ['noindex' => true]);
        }
        if (!$this->authenticated()) {
            return $this->page('admin', 'Administration', ['enabled' => true, 'authenticated' => false], ['noindex' => true]);
        }
        $repository = new ContributionRepository($this->app->db);
        $top = array_map(static fn (array $row): array => $row + ['title' => Museum::archive($row['archive_id'])['title'] ?? $row['archive_id']], $repository->topArchives());
        return $this->page('admin', 'Administration', [
            'enabled' => true,
            'authenticated' => true,
            'stats' => $repository->stats(),
            'top' => $top,
            'pending' => $repository->byStatus('pending'),
            'approved' => $repository->byStatus('approved', 20),
        ], ['noindex' => true]);
    }

    public function login(): Response
    {
        $hash = (string) Config::get('admin.password_hash', '');
        if ($hash === '') {
            throw new HttpException(404, 'Administration désactivée.');
        }
        [$max, $window] = Config::get('security.rate_limits.admin_login', [5, 900]);
        if (!(new RateLimiter($this->app->db))->hit('ip:' . $this->request->ip(), 'admin_login', (int) $max, (int) $window)) {
            throw new HttpException(429, 'Trop de tentatives de connexion. Réessayez dans quelques minutes.', ['Retry-After' => (string) $window]);
        }
        $password = $this->request->input('password');
        if ($password === '' || strlen($password) > 200 || !password_verify($password, $hash)) {
            Logger::warning('Admin login failed');
            usleep(random_int(200, 400) * 1000);
            $this->notice('Mot de passe incorrect.', 'warning');
            return Response::redirect('/administration');
        }
        Session::regenerate();
        Session::set('admin_at', time());
        Logger::info('Admin login succeeded');
        $this->notice('Connexion réussie.');
        return Response::redirect('/administration');
    }

    public function logout(): Response
    {
        Session::forget('admin_at');
        Session::regenerate();
        $this->notice('Vous êtes déconnecté·e.');
        return Response::redirect('/administration');
    }

    public function moderate(string $id): Response
    {
        if (!$this->authenticated()) {
            throw new HttpException(403, 'Connexion requise.');
        }
        $this->throttle('admin');
        if (!ctype_digit($id)) {
            throw new HttpException(400, 'Identifiant invalide.');
        }
        $decision = $this->request->input('decision');
        $status = ['approuver' => 'approved', 'refuser' => 'rejected'][$decision] ?? throw new HttpException(400, 'Décision inconnue.');
        $ok = (new ContributionRepository($this->app->db))->moderate((int) $id, $status);
        $this->notice($ok ? ($status === 'approved' ? 'Contribution publiée.' : 'Contribution refusée.') : 'Contribution introuvable.', $ok ? 'success' : 'warning');
        return Response::redirect('/administration#moderation');
    }

    private function authenticated(): bool
    {
        $at = (int) Session::get('admin_at', 0);
        if ($at === 0) {
            return false;
        }
        if (time() - $at > (int) Config::get('admin.idle_seconds', 1800)) {
            Session::forget('admin_at');
            return false;
        }
        Session::set('admin_at', time());
        return true;
    }
}
