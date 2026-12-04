<?php
declare(strict_types=1);

namespace Chronos\Controllers;

use Chronos\Core\Application;
use Chronos\Core\Config;
use Chronos\Core\HttpException;
use Chronos\Core\Request;
use Chronos\Core\Response;
use Chronos\Core\Session;
use Chronos\Core\View;
use Chronos\Repositories\RateLimiter;
use Chronos\Services\Visitor;

/** Contrôleur de base : rendu, redirections, notifications et limitation de débit. */
abstract class Controller
{
    public function __construct(protected readonly Application $app, protected readonly Request $request)
    {
    }

    protected function visitor(): Visitor
    {
        return $this->app->visitor();
    }

    protected function page(string $template, string $title, array $data = [], array $layout = []): Response
    {
        return Response::html(View::page($template, ['title' => $title] + $data, $layout));
    }

    /** Redirection 303 après POST (motif PRG) vers un chemin local validé. */
    protected function back(string $fallback, string $fragment = ''): Response
    {
        $target = safe_path($this->request->input('_return'), $fallback);
        if ($fragment !== '' && !str_contains($target, '#')) {
            $target .= '#' . $fragment;
        }
        return Response::redirect($target);
    }

    protected function notice(string $message, string $tone = 'success'): void
    {
        Session::flash('notice', ['text' => $message, 'tone' => $tone]);
    }

    protected function throttle(string $action): void
    {
        [$max, $window] = Config::get('security.rate_limits.' . $action, [60, 60]);
        $limiter = new RateLimiter($this->app->db);
        if (!$limiter->hit($this->visitor()->rateBucket(), $action, (int) $max, (int) $window)) {
            throw new HttpException(429, 'Trop de tentatives en peu de temps. Patientez un instant puis réessayez.', ['Retry-After' => (string) $window]);
        }
    }
}
