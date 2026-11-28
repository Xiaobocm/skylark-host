<?php
declare(strict_types=1);

namespace App\Core;

use Closure;

final class Router
{
    private array $routes = [];

    public function get(string $path, array|Closure $handler, ?string $middleware = null): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|Closure $handler, ?string $middleware = null): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function any(string $path, array|Closure $handler, ?string $middleware = null): void
    {
        $this->add('GET', $path, $handler, $middleware);
        $this->add('POST', $path, $handler, $middleware);
    }

    public function add(string $method, string $path, array|Closure $handler, ?string $middleware = null): void
    {
        $path = '/' . trim($path, '/');
        $path = $path === '/' ? '/' : rtrim($path, '/');
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();
        $allowed = [];

        foreach ($this->routes as $route) {
            $params = $this->match($route['path'], $path);
            if ($params === null) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }
            $this->runMiddleware($route['middleware']);
            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $action] = $handler;
                $controller = new $class();
                $controller->{$action}($request, $params);
            } else {
                $handler($request, $params);
            }
            return;
        }

        if ($allowed !== []) {
            http_response_code(405);
            View::render('errors/405', ['pageTitle' => '请求方式不被允许'], 'layouts/blank');
            return;
        }

        http_response_code(404);
        View::render('errors/404', ['pageTitle' => '页面不存在'], 'layouts/blank');
    }

    private function match(string $routePath, string $path): ?array
    {
        if ($routePath === $path) {
            return [];
        }
        $pattern = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/',
            static fn (array $m): string => '(?P<' . $m[1] . '>[^/]+)',
            $routePath
        );
        $pattern = '#^' . $pattern . '$#';
        if (!preg_match($pattern, $path, $matches)) {
            return null;
        }
        $params = [];
        foreach ($matches as $key => $value) {
            if (is_string($key)) {
                $params[$key] = urldecode($value);
            }
        }
        return $params;
    }

    private function runMiddleware(?string $middleware): void
    {
        match ($middleware) {
            'admin' => Auth::requireAdmin(),
            'client' => Auth::requireClient(),
            default => null,
        };
    }
}
