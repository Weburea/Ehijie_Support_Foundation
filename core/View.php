<?php

declare(strict_types=1);

namespace Core;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Plain PHP templates. Inside a template, $this is the View, so it can call
 * $this->extend(), $this->start(), $this->stop(), $this->section() and $this->partial().
 * Print data only through e().
 */
final class View
{
    private ?string $layout = null;

    /** @var array<string, mixed> */
    private array $layoutData = [];

    /** @var array<string, string> */
    private array $sections = [];

    /** @var list<string> */
    private array $openSections = [];

    public function __construct(private readonly string $viewsPath)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function make(string $name, array $data = []): string
    {
        return (new self(App::instance()->basePath('resources/views')))->render($name, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(string $name, array $data = []): string
    {
        $content = $this->evaluate($name, $data);

        if ($this->layout === null) {
            return $content;
        }

        $layout = $this->layout;
        $this->layout = null;
        $this->sections['content'] ??= $content;

        return $this->evaluate($layout, array_merge($data, $this->layoutData));
    }

    public function exists(string $name): bool
    {
        return is_file($this->path($name));
    }

    /**
     * Wrap this template in a layout.
     *
     * @param array<string, mixed> $data
     */
    public function extend(string $layout, array $data = []): void
    {
        $this->layout = $layout;
        $this->layoutData = $data;
    }

    public function start(string $name): void
    {
        $this->openSections[] = $name;
        ob_start();
    }

    public function stop(): void
    {
        $name = array_pop($this->openSections);
        if ($name === null) {
            throw new RuntimeException('stop() called without start().');
        }
        $this->sections[$name] = (string) ob_get_clean();
    }

    /**
     * Section HTML is template output, already escaped where it was written.
     */
    public function section(string $name, string $default = ''): string
    {
        return $this->sections[$name] ?? $default;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function partial(string $name, array $data = []): string
    {
        return (new self($this->viewsPath))->render($name, $data);
    }

    private function path(string $name): string
    {
        if (! preg_match('#^[a-z0-9_\-]+(/[a-z0-9_\-]+)*$#i', $name)) {
            throw new InvalidArgumentException("Invalid view name [{$name}].");
        }

        return $this->viewsPath . '/' . $name . '.php';
    }

    /**
     * @param array<string, mixed> $data
     */
    private function evaluate(string $name, array $data): string
    {
        $path = $this->path($name);
        if (! is_file($path)) {
            throw new RuntimeException("View [{$name}] not found.");
        }

        $level = ob_get_level();
        ob_start();

        try {
            (function (string $__path, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__path;
            })->call($this, $path, $data);
        } catch (Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }

        return (string) ob_get_clean();
    }
}
