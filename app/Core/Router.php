<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Encaminhador de rotas com suporte a parâmetros dinâmicos e middleware.
 */
final class Router
{
    /** @var array<int,array{method:string,pattern:string,handler:array{0:class-string,1:string},middleware:array<int,mixed>}> */
    private array $routes = [];

    /** @param array<int,mixed> $middleware classe ou [classe, parâmetro] */
    public function add(string $method, string $pattern, array $handler, array $middleware = []): void
    {
        $this->routes[] = [
            'method'     => strtoupper($method),
            'pattern'    => '/' . trim($pattern, '/'),
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    /** @param array<int,mixed> $middleware */
    public function get(string $pattern, array $handler, array $middleware = []): void
    {
        $this->add('GET', $pattern, $handler, $middleware);
    }

    /** @param array<int,mixed> $middleware */
    public function post(string $pattern, array $handler, array $middleware = []): void
    {
        $this->add('POST', $pattern, $handler, $middleware);
    }

    public function dispatch(Request $request): void
    {
        $path   = $request->path();
        $method = $request->method();

        $allowedMethods = [];

        foreach ($this->routes as $route) {
            $params = $this->match($route['pattern'], $path);
            if ($params === null) {
                continue;
            }

            if ($route['method'] !== $method) {
                $allowedMethods[] = $route['method'];
                continue;
            }

            // Executar middleware
            foreach ($route['middleware'] as $entry) {
                if (is_array($entry)) {
                    $middlewareClass = $entry[0];
                    $parameter = $entry[1] ?? null;
                    $middleware = new $middlewareClass($parameter);
                } else {
                    $middleware = new $entry();
                }
                if (method_exists($middleware, 'handle')) {
                    $middleware->handle($request);
                }
            }

            [$controllerClass, $action] = $route['handler'];
            $controller = new $controllerClass($request);
            $controller->{$action}(...array_values($params));
            return;
        }

        if ($allowedMethods !== []) {
            abort(405, 'Método não permitido para este recurso.');
        }

        abort(404, 'A página solicitada não existe.');
    }

    /**
     * Verifica se o padrão corresponde ao caminho e devolve os parâmetros.
     * Padrão suporta segmentos dinâmicos como {id}.
     * @return array<string,string>|null
     */
    private function match(string $pattern, string $path): ?array
    {
        $regex = preg_replace_callback('#\{([a-zA-Z_][a-zA-Z0-9_]*)\}#', static function ($m) {
            return '(?P<' . $m[1] . '>[^/]+)';
        }, $pattern);

        $regex = '#^' . $regex . '$#';

        if (preg_match($regex, $path, $matches)) {
            return array_filter($matches, static fn ($key) => !is_int($key), ARRAY_FILTER_USE_KEY);
        }
        return null;
    }
}
