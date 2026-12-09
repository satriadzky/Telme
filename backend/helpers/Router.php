<?php

declare(strict_types=1);

namespace TelMe\Helpers;

final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, handler: callable, middleware: array<int, callable>}> */
    private array $routes = [];

    /**
     * @param array<int, callable> $middleware
     */
    public function add(string $method, string $pattern, callable $handler, array $middleware = []): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', '(?P<$1>[^/]+)', $normalized);
        $regex = '#^' . $regex . '$#';

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalized,
            'regex' => $regex,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $path = $request->getPath();
        $method = $request->getMethod();
        $matchedPath = false;
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $matches) === 1) {
                $matchedPath = true;
                $allowedMethods[] = $route['method'];

                if ($route['method'] === $method) {
                    $params = [];
                    foreach ($matches as $k => $v) {
                        if (is_string($k)) {
                            $params[$k] = $v;
                        }
                    }
                    $request->setParams($params);

                    foreach ($route['middleware'] as $mw) {
                        $mw($request);
                    }

                    ($route['handler'])($request);
                    return;
                }
            }
        }

        if ($matchedPath) {
            header('Allow: ' . implode(', ', array_unique($allowedMethods)));
            throw new AppException('Metode HTTP tidak diizinkan untuk endpoint ini.', 405);
        }

        throw new AppException('Endpoint tidak ditemukan.', 404);
    }
}
