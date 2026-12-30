<?php

declare(strict_types=1);

namespace Core;

use Closure;
use Dotenv\Dotenv;
use RuntimeException;
use Throwable;

final class App
{
    private static ?self $instance = null;

    /** @var array<string, mixed> */
    private array $config = [];

    private Router $router;

    /** The request being handled, for code that builds page addresses. */
    private ?Request $request = null;

    private function __construct(private readonly string $basePath)
    {
    }

    /**
     * Load .env and config, set up error handling and read the route files.
     * Tests pass $registerHandlers = false so PHPUnit keeps its own handlers.
     */
    public static function boot(string $basePath, bool $registerHandlers = true): self
    {
        $app = new self(rtrim($basePath, '/\\'));
        self::$instance = $app;

        Dotenv::createImmutable($app->basePath)->safeLoad();

        foreach (glob($app->basePath('config/*.php')) ?: [] as $file) {
            $app->config[basename($file, '.php')] = require $file;
        }

        date_default_timezone_set((string) $app->config('app.timezone', 'UTC'));

        ErrorHandler::configure((bool) $app->config('app.debug'), $app->basePath('storage/logs'));
        if ($registerHandlers) {
            ErrorHandler::register();
        }

        $app->router = new Router($app->config('app.middleware', []));
        $app->loadRoutes();

        return $app;
    }

    public static function instance(): self
    {
        return self::$instance ?? throw new RuntimeException('The app has not been booted.');
    }

    public function basePath(string $path = ''): string
    {
        return $this->basePath . ($path === '' ? '' : '/' . ltrim($path, '/'));
    }

    /**
     * Read config with dots, such as config('app.name').
     */
    public function config(string $key, mixed $default = null): mixed
    {
        $value = $this->config;
        foreach (explode('.', $key) as $part) {
            if (! is_array($value) || ! array_key_exists($part, $value)) {
                return $default;
            }
            $value = $value[$part];
        }

        return $value;
    }

    /**
     * Change a config value while the app runs, such as switching a feature on in a test.
     */
    public function setConfig(string $key, mixed $value): void
    {
        $parts = explode('.', $key);
        $config = &$this->config;
        foreach ($parts as $part) {
            if (! isset($config[$part]) || ! is_array($config[$part])) {
                $config[$part] = [];
            }
            $config = &$config[$part];
        }
        $config = $value;
    }

    public function router(): Router
    {
        return $this->router;
    }

    /**
     * The request being handled, or null outside a request (for example in the command line).
     */
    public function request(): ?Request
    {
        return $this->request;
    }

    public function handle(Request $request): Response
    {
        $this->request = $request;
        $dispatch = function (Request $request): Response {
            try {
                if (! $this->isStateless($request)) {
                    Session::start(
                        (string) $this->config('app.session.name', 'efsession'),
                        (int) $this->config('app.session.lifetime', 120),
                        $request->isSecure(),
                    );
                }

                return $this->router->dispatch($request);
            } catch (Throwable $e) {
                return ErrorHandler::render($e, $request);
            }
        };

        // Global middleware wraps everything, error pages included.
        $pipeline = array_reduce(
            array_reverse($this->config('app.global_middleware', [])),
            function (Closure $next, string $name): Closure {
                $class = $this->config('app.middleware.' . $name);

                return fn (Request $request): Response => (new $class())->handle($request, $next);
            },
            $dispatch,
        );

        return $pipeline($request);
    }

    /**
     * The API and webhooks use tokens and signatures, not sessions.
     */
    private function isStateless(Request $request): bool
    {
        return str_starts_with($request->path(), '/api/') || str_starts_with($request->path(), '/webhooks/');
    }

    private function loadRoutes(): void
    {
        $web = $this->config('app.web_middleware', []);
        $groups = [
            'web' => ['middleware' => $web],
            'admin' => ['prefix' => (string) $this->config('app.admin_path', 'manage'), 'middleware' => $web],
            'api' => ['prefix' => 'api/v1'],
            'webhooks' => ['prefix' => 'webhooks'],
        ];

        foreach ($groups as $file => $attributes) {
            $path = $this->basePath('routes/' . $file . '.php');
            $this->router->group($attributes, static function (Router $router) use ($path): void {
                require $path;
            });
        }
    }
}
