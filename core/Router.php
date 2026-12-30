<?php

declare(strict_types=1);

namespace Core;

use Closure;
use Core\Exceptions\HttpException;
use Core\Exceptions\NotFoundException;
use InvalidArgumentException;

final class Router
{
    /**
     * @var list<array{methods: list<string>, path: string, regex: string, action: Closure|array{0: class-string, 1: string}, middleware: list<string>}>
     */
    private array $routes = [];

    /**
     * @var list<array{prefix?: string, middleware?: list<string>}>
     */
    private array $groupStack = [];

    /**
     * @param array<string, class-string<Middleware>> $aliases Short names used in route files, such as "csrf".
     */
    public function __construct(private readonly array $aliases = [])
    {
    }

    /**
     * @param Closure|array{0: class-string, 1: string} $action
     * @param list<string> $middleware
     */
    public function get(string $path, Closure|array $action, array $middleware = []): void
    {
        $this->add(['GET', 'HEAD'], $path, $action, $middleware);
    }

    /**
     * @param Closure|array{0: class-string, 1: string} $action
     * @param list<string> $middleware
     */
    public function post(string $path, Closure|array $action, array $middleware = []): void
    {
        $this->add(['POST'], $path, $action, $middleware);
    }

    /**
     * @param Closure|array{0: class-string, 1: string} $action
     * @param list<string> $middleware
     */
    public function put(string $path, Closure|array $action, array $middleware = []): void
    {
        $this->add(['PUT'], $path, $action, $middleware);
    }

    /**
     * @param Closure|array{0: class-string, 1: string} $action
     * @param list<string> $middleware
     */
    public function patch(string $path, Closure|array $action, array $middleware = []): void
    {
        $this->add(['PATCH'], $path, $action, $middleware);
    }

    /**
     * @param Closure|array{0: class-string, 1: string} $action
     * @param list<string> $middleware
     */
    public function delete(string $path, Closure|array $action, array $middleware = []): void
    {
        $this->add(['DELETE'], $path, $action, $middleware);
    }

    /**
     * Routes added inside the callback share a path prefix and middleware.
     *
     * @param array{prefix?: string, middleware?: list<string>} $attributes
     * @param Closure(Router): void $routes
     */
    public function group(array $attributes, Closure $routes): void
    {
        $this->groupStack[] = $attributes;
        try {
            $routes($this);
        } finally {
            array_pop($this->groupStack);
        }
    }

    /**
     * @param list<string> $methods
     * @param Closure|array{0: class-string, 1: string} $action
     * @param list<string> $middleware
     */
    private function add(array $methods, string $path, Closure|array $action, array $middleware): void
    {
        $prefix = '';
        $groupMiddleware = [];
        foreach ($this->groupStack as $group) {
            $prefix .= '/' . trim($group['prefix'] ?? '', '/');
            $groupMiddleware = array_merge($groupMiddleware, $group['middleware'] ?? []);
        }

        $full = '/' . trim(preg_replace('#/+#', '/', $prefix . '/' . trim($path, '/')) ?? '', '/');

        $this->routes[] = [
            'methods' => $methods,
            'path' => $full,
            'regex' => $this->compile($full),
            'action' => $action,
            'middleware' => array_values(array_merge($groupMiddleware, $middleware)),
        ];
    }

    /**
     * Turn "/events/{slug}" into a pattern. Parameters match one whole path segment.
     */
    private function compile(string $path): string
    {
        if ($path === '/') {
            return '#^/$#';
        }

        $parts = [];
        foreach (explode('/', ltrim($path, '/')) as $segment) {
            $parts[] = preg_match('/^\{([a-zA-Z_][a-zA-Z0-9_]*)\}$/', $segment, $m)
                ? '(?P<' . $m[1] . '>[^/]+)'
                : preg_quote($segment, '#');
        }

        return '#^/' . implode('/', $parts) . '$#';
    }

    /**
     * Every route: methods, path and middleware names. Used by the security tests.
     *
     * @return list<array{methods: list<string>, path: string, middleware: list<string>}>
     */
    public function routes(): array
    {
        return array_map(static fn (array $route): array => [
            'methods' => $route['methods'],
            'path' => $route['path'],
            'middleware' => $route['middleware'],
        ], $this->routes);
    }

    public function dispatch(Request $request): Response
    {
        $allowed = [];

        foreach ($this->routes as $route) {
            if (! preg_match($route['regex'], $request->path(), $matches)) {
                continue;
            }

            if (! in_array($request->method(), $route['methods'], true)) {
                $allowed = array_merge($allowed, $route['methods']);
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = rawurldecode($value);
                }
            }

            return $this->run($route, $request->withRouteParams($params), $params);
        }

        if ($allowed !== []) {
            throw new HttpException(405, 'Method not allowed.', ['Allow' => implode(', ', array_unique($allowed))]);
        }

        throw new NotFoundException();
    }

    /**
     * @param array{action: Closure|array{0: class-string, 1: string}, middleware: list<string>} $route
     * @param array<string, string> $params
     */
    private function run(array $route, Request $request, array $params): Response
    {
        $core = fn (Request $request): Response => $this->callAction($route['action'], $request, $params);

        $pipeline = array_reduce(
            array_reverse($route['middleware']),
            function (Closure $next, string $name): Closure {
                [$middleware, $arguments] = $this->resolveMiddleware($name);

                return fn (Request $request): Response => $middleware->handle($request, $next, ...$arguments);
            },
            $core,
        );

        return $pipeline($request);
    }

    /**
     * "throttle:5,1" gives the Throttle middleware the arguments "5" and "1".
     *
     * @return array{0: Middleware, 1: list<string>}
     */
    private function resolveMiddleware(string $name): array
    {
        [$alias, $argumentList] = array_pad(explode(':', $name, 2), 2, '');
        $class = $this->aliases[$alias] ?? null;

        if ($class === null) {
            throw new InvalidArgumentException("Unknown middleware [{$alias}].");
        }

        return [new $class(), $argumentList === '' ? [] : explode(',', $argumentList)];
    }

    /**
     * @param Closure|array{0: class-string, 1: string} $action
     * @param array<string, string> $params
     */
    private function callAction(Closure|array $action, Request $request, array $params): Response
    {
        if (is_array($action)) {
            [$class, $method] = $action;
            $action = (new $class())->$method(...);
        }

        $result = $action($request, ...array_values($params));

        return $result instanceof Response ? $result : Response::html((string) $result);
    }
}
