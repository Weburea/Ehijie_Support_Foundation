<?php

declare(strict_types=1);

use Core\App;
use Core\Session;

if (! function_exists('e')) {
    /**
     * Escape a value for HTML. Use for every value printed in a view.
     */
    function e(mixed $value): string
    {
        if ($value instanceof Stringable) {
            $value = (string) $value;
        }

        return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (! function_exists('env')) {
    /**
     * Read an environment value. "true", "false", "null" and "empty" become real values.
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null) {
            return $default;
        }

        return match (strtolower((string) $value)) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            'empty', '(empty)' => '',
            default => $value,
        };
    }
}

if (! function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return App::instance()->config($key, $default);
    }
}

if (! function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        return App::instance()->basePath($path);
    }
}

if (! function_exists('url')) {
    /**
     * Full address of a page on this site, such as url('/events').
     */
    function url(string $path = '/'): string
    {
        return config('app.url') . '/' . ltrim($path, '/');
    }
}

if (! function_exists('asset')) {
    /**
     * Address of a built file. Vite sources such as "resources/css/app.css" are looked up
     * in the build manifest and give "" until "npm run build" has been run.
     * Anything else is treated as a file in public/.
     */
    function asset(string $path): string
    {
        if (! str_starts_with($path, 'resources/')) {
            return url($path);
        }

        static $manifest = null;
        if ($manifest === null) {
            $file = base_path('public/assets/build/.vite/manifest.json');
            $manifest = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        }

        $built = $manifest[$path]['file'] ?? null;

        return $built === null ? '' : url('assets/build/' . $built);
    }
}

if (! function_exists('setting')) {
    /**
     * A site setting, such as setting('phone'). "" means hide it.
     */
    function setting(string $key, string $default = ''): string
    {
        return \App\Services\Settings::get($key, $default);
    }
}

if (! function_exists('icon')) {
    /**
     * An inline SVG icon from resources/svg/icons. Decorative unless a label is given.
     */
    function icon(string $name, string $class = 'size-5', string $label = ''): string
    {
        static $cache = [];

        if (! preg_match('/^[a-z0-9-]+$/', $name)) {
            return '';
        }

        $cache[$name] ??= (string) @file_get_contents(base_path('resources/svg/icons/' . $name . '.svg'));
        if ($cache[$name] === '') {
            return '';
        }

        $a11y = $label === ''
            ? 'aria-hidden="true" focusable="false"'
            : 'role="img" aria-label="' . e($label) . '"';

        return preg_replace('/^<svg\b/', '<svg class="' . e($class) . '" ' . $a11y, $cache[$name], 1) ?? '';
    }
}

if (! function_exists('active_path')) {
    /**
     * True when the current address is this path or below it, for "current page" marks.
     */
    function active_path(string $path): bool
    {
        $current = Core\Request::stripBaseFolder(
            (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH),
            (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'),
        );
        $current = '/' . trim($current, '/');
        $path = '/' . trim($path, '/');

        return $path === '/' ? $current === '/' : ($current === $path || str_starts_with($current, $path . '/'));
    }
}

if (! function_exists('old')) {
    /**
     * A value the visitor typed before the form was sent back with errors.
     */
    function old(string $key, string $default = ''): string
    {
        $value = Session::get('old', [])[$key] ?? $default;

        return is_scalar($value) ? (string) $value : $default;
    }
}

if (! function_exists('error')) {
    /**
     * The validation message for a field, or "".
     */
    function error(string $field): string
    {
        return (string) (Session::get('errors', [])[$field] ?? '');
    }
}

if (! function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Session::token();
    }
}

if (! function_exists('csrf_field')) {
    /**
     * Hidden form token. Put inside every form that posts.
     */
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(Session::token()) . '">';
    }
}
