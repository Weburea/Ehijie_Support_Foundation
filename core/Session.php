<?php

declare(strict_types=1);

namespace Core;

/**
 * Wraps the PHP session. Flash values last for the next request only.
 */
final class Session
{
    public static function start(string $name, int $lifetimeMinutes, bool $secure): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Tests and the command line have no browser, so keep the session in memory.
        if (PHP_SAPI === 'cli') {
            $_SESSION ??= [];
            self::ageFlash();

            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) ($lifetimeMinutes * 60));

        session_name($name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $last = $_SESSION['_last_activity'] ?? null;
        if (is_int($last) && time() - $last > $lifetimeMinutes * 60) {
            self::invalidate();
        }
        $_SESSION['_last_activity'] = time();

        self::ageFlash();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = self::get($key, $default);
        self::forget($key);

        return $value;
    }

    /**
     * Store a value for the next request only.
     */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
        $_SESSION['_flash']['new'][] = $key;
    }

    /**
     * The form token. Created once per session.
     */
    public static function token(): string
    {
        if (! is_string($_SESSION['_token'] ?? null) || $_SESSION['_token'] === '') {
            $_SESSION['_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_token'];
    }

    /**
     * New session ID, same data. Call at login and logout.
     */
    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        unset($_SESSION['_token']);
    }

    /**
     * Clear all data and start a fresh session ID.
     */
    public static function invalidate(): void
    {
        $_SESSION = [];
        self::regenerate();
    }

    /**
     * Remove values flashed two requests ago and mark this request's as old.
     */
    private static function ageFlash(): void
    {
        // A key flashed again by the last request keeps its newer value.
        $renewed = $_SESSION['_flash']['new'] ?? [];
        foreach ($_SESSION['_flash']['old'] ?? [] as $key) {
            if (! in_array($key, $renewed, true)) {
                unset($_SESSION[$key]);
            }
        }

        $_SESSION['_flash'] = ['old' => $_SESSION['_flash']['new'] ?? [], 'new' => []];
    }
}
