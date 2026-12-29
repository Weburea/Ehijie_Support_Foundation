<?php

declare(strict_types=1);

namespace App\Services;

use Core\Request;
use RuntimeException;

/**
 * Quiet spam checks for public forms, on top of the form token and rate limits:
 * a hidden "website" field that people never fill in, and a signed start time,
 * because a form sent within a few seconds of loading was not typed by a person.
 */
final class FormGuard
{
    public const HONEYPOT = 'website';

    public const STARTED = '_started';

    private const MIN_SECONDS = 3;

    private const MAX_SECONDS = 86400;

    /**
     * Hidden fields to place inside every public form.
     */
    public static function fields(): string
    {
        return '<div class="hidden" aria-hidden="true">'
            . '<label>Leave this empty <input type="text" name="' . self::HONEYPOT . '" value="" tabindex="-1" autocomplete="off"></label>'
            . '</div>'
            . '<input type="hidden" name="' . self::STARTED . '" value="' . e(self::token()) . '">';
    }

    /**
     * A signed record of when the form was shown.
     */
    public static function token(?int $time = null): string
    {
        $time ??= time();

        return $time . '.' . hash_hmac('sha256', 'form-started|' . $time, self::key());
    }

    /**
     * True when the request looks automated. Such requests are thanked but not stored.
     */
    public static function isSpam(Request $request): bool
    {
        if (trim((string) $request->input(self::HONEYPOT, '')) !== '') {
            return true;
        }

        $token = $request->input(self::STARTED);
        if (! is_string($token) || ! preg_match('/^(\d{9,11})\.([a-f0-9]{64})$/', $token, $m)) {
            return true;
        }

        if (! hash_equals(hash_hmac('sha256', 'form-started|' . $m[1], self::key()), $m[2])) {
            return true;
        }

        $age = time() - (int) $m[1];

        return $age < self::MIN_SECONDS || $age > self::MAX_SECONDS;
    }

    private static function key(): string
    {
        $key = (string) config('app.key');

        if ($key === '') {
            throw new RuntimeException('APP_KEY is empty. Run: php cli.php key:generate');
        }

        return $key;
    }
}
