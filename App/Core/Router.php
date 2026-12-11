<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $uri, callable|array $action, array $middleware = []): void
    {
        $this->add('GET', $uri, $action, $middleware);
    }

    public function post(string $uri, callable|array $action, array $middleware = []): void
    {
        $this->add('POST', $uri, $action, $middleware);
    }

    public function put(string $uri, callable|array $action, array $middleware = []): void
    {
        $this->add('PUT', $uri, $action, $middleware);
    }

    public function delete(string $uri, callable|array $action, array $middleware = []): void
    {
        $this->add('DELETE', $uri, $action, $middleware);
    }

    private function add(string $method, string $uri, callable|array $action, array $middleware): void
    {
        $this->routes[$method][] = [
            'uri' => $uri === '' ? '/' : (rtrim($uri, '/') ?: '/'),
            'action' => $action,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        try {
            $method = $request->method();
            $path = $request->path();

            foreach ($this->routes[$method] ?? [] as $route) {
                $params = $this->match($route['uri'], $path);

                if ($params === null) {
                    continue;
                }

                $request->setRouteParams($params);

                foreach ($route['middleware'] as $middleware) {
                    Middleware::handle($middleware, $request);
                }

                $this->invoke($route['action'], $request);

                return;
            }

            if ($request->expectsJson()) {
                Response::json(['message' => 'Not found'], 404);
            }

            Response::abort(404, 'The page you requested could not be found.');
        } catch (\Throwable $throwable) {
            ErrorHandler::report($throwable, [
                'route_path' => $request->path(),
                'route_method' => $request->method(),
            ]);

            throw $throwable;
        }
    }

    private function match(string $routeUri, string $path): ?array
    {
        $pattern = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_-]*)\}#', '(?P<$1>[^/]+)', $routeUri);
        $pattern = '#^' . $pattern . '$#';

        if (!preg_match($pattern, $path, $matches)) {
            return null;
        }

        return array_filter(
            $matches,
            static fn (string|int $key): bool => !is_int($key),
            ARRAY_FILTER_USE_KEY
        );
    }

    private function invoke(callable|array $action, Request $request): void
    {
        if (is_callable($action)) {
            $action($request);

            return;
        }

        [$class, $method] = $action;
        $controller = new $class();
        $controller->{$method}($request);
    }
}
