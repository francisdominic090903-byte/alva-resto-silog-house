<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<string, array<int, array{pattern: string, regex: string, handler: callable}>> */
    private array $routes = [
        'GET' => [],
        'POST' => [],
    ];

    public function get(string $pattern, callable $handler): void
    {
        $this->addRoute('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->addRoute('POST', $pattern, $handler);
    }

    private function addRoute(string $method, string $pattern, callable $handler): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }

        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalized);
        $regex = '#^' . $regex . '$#';

        $this->routes[$method][] = [
            'pattern' => $normalized,
            'regex' => $regex,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        $effectiveMethod = $method === 'HEAD' ? 'GET' : $method;
        $path = parse_url($uri, PHP_URL_PATH);
        if ($path === false) {
            http_response_code(400);
            echo '400 Bad Request';
            return;
        }
        $normalizedPath = is_string($path) && $path !== '' ? '/' . trim($path, '/') : '/';
        if ($normalizedPath === '//') {
            $normalizedPath = '/';
        }

        $routes = $this->routes[$effectiveMethod] ?? [];
        foreach ($routes as $route) {
            if (preg_match($route['regex'], $normalizedPath, $matches) === 1) {
                $params = array_filter(
                    $matches,
                    static fn (int|string $key): bool => is_string($key),
                    ARRAY_FILTER_USE_KEY
                );
                call_user_func($route['handler'], $params);
                return;
            }
        }

        // Check if path exists under another HTTP method -> 405 Method Not Allowed
        $allowedMethods = [];
        foreach ($this->routes as $otherMethod => $otherRoutes) {
            if ($otherMethod === $effectiveMethod) {
                continue;
            }
            foreach ($otherRoutes as $route) {
                if (preg_match($route['regex'], $normalizedPath) === 1) {
                    $allowedMethods[] = $otherMethod;
                    if ($otherMethod === 'GET') {
                        $allowedMethods[] = 'HEAD';
                    }
                }
            }
        }

        if ($allowedMethods !== []) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_unique($allowedMethods)));
            echo '405 Method Not Allowed';
            return;
        }

        http_response_code(404);
        echo '404 Not Found';
    }
}
