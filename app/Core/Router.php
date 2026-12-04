<?php
declare(strict_types=1);

namespace Chronos\Core;

/**
 * Routeur minimal : méthode + motif avec paramètres {nom} (lettres minuscules, chiffres, tirets).
 * Retourne la cible et les paramètres, ou signale 404 / 405.
 */
final class Router
{
    /** @var array<string, list<array{regex:string, handler:array{0:class-string,1:string}, pattern:string}>> */
    private array $routes = [];

    public function get(string $pattern, array $handler): self
    {
        return $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, array $handler): self
    {
        return $this->add('POST', $pattern, $handler);
    }

    public function add(string $method, string $pattern, array $handler): self
    {
        $regex = '#\A' . preg_replace('#\\\\\{([a-z]+)\\\\\}#', '(?P<$1>[a-z0-9-]{1,120})', preg_quote($pattern, '#')) . '\z#';
        $this->routes[$method][] = ['regex' => $regex, 'handler' => $handler, 'pattern' => $pattern];
        return $this;
    }

    /**
     * @return array{status:int, handler?:array{0:class-string,1:string}, params?:array<string,string>, allow?:list<string>}
     */
    public function match(string $method, string $path): array
    {
        $lookup = $method === 'HEAD' ? 'GET' : $method;
        foreach ($this->routes[$lookup] ?? [] as $route) {
            if (preg_match($route['regex'], $path, $m)) {
                $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                return ['status' => 200, 'handler' => $route['handler'], 'params' => $params];
            }
        }
        $allow = [];
        foreach ($this->routes as $verb => $routes) {
            foreach ($routes as $route) {
                if (preg_match($route['regex'], $path)) {
                    $allow[] = $verb;
                }
            }
        }
        return $allow ? ['status' => 405, 'allow' => array_values(array_unique($allow))] : ['status' => 404];
    }

    /** @return list<string> motifs GET sans paramètre (plan du site) */
    public function staticGetPaths(): array
    {
        return array_values(array_filter(
            array_map(static fn (array $r): string => $r['pattern'], $this->routes['GET'] ?? []),
            static fn (string $p): bool => !str_contains($p, '{')
        ));
    }
}
