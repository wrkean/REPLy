<?php

declare(strict_types=1);

namespace Reply;

final class Router
{
    /** @var array<string, list<array{0: string, 1: callable}>> */
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    /** '/profile/{username}' becomes a regex; the named parts are passed to the handler. */
    private function add(string $method, string $pattern, callable $handler): void
    {
        $regex = preg_replace_callback(
            '#[{]([A-Za-z0-9_]+)[}]|[^{]+#',
            static fn(array $m): string => isset($m[1])
                ? '(?P<' . $m[1] . '>[^/]+)'
                : preg_quote($m[0], '#'),
            $pattern
        );
        $this->routes[$method][] = ['#^' . $regex . '$#D', $handler];
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = $method === 'HEAD' ? 'GET' : strtoupper($method);
        $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
        $path = $path === '' ? '/' : ($path === '/' ? '/' : rtrim($path, '/'));

        $allowed = [];
        foreach ($this->routes as $routeMethod => $routes) {
            foreach ($routes as [$regex, $handler]) {
                if (!preg_match($regex, $path, $matches)) {
                    continue;
                }
                if ($routeMethod !== $method) {
                    $allowed[] = $routeMethod;
                    continue;
                }
                if ($method !== 'GET') {
                    Csrf::verify(); // every state-changing request is protected by default
                }
                $handler(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));

                return;
            }
        }

        if ($allowed !== []) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            abort(405);
        }
        abort(404);
    }
}
