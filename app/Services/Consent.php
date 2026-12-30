<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Page;
use Core\App;
use Core\Request;

/**
 * The visitor's cookie choice: necessary cookies are always on; analytics and
 * marketing are off until accepted. The choice is kept in a cookie with its
 * date and the policy version, and asked again after 12 months or when the
 * Cookie Policy changes (its last-changed time is the version).
 */
final class Consent
{
    public const COOKIE = 'ef_consent';

    public const GROUPS = ['analytics', 'marketing'];

    private const MAX_AGE = 365 * 86400;

    /** @var array{0: ?Request, 1: string}|null The version, worked out once per request. */
    private static ?array $version = null;

    /**
     * The visitor's valid choice, or null when there is none to use.
     *
     * @return array{analytics: bool, marketing: bool, at: int}|null
     */
    public static function choice(?Request $request = null): ?array
    {
        $request ??= App::instance()->request();
        $raw = $request?->cookie(self::COOKIE);
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        parse_str($raw, $parts);
        $at = (int) ($parts['t'] ?? 0);
        if (($parts['v'] ?? '') !== self::version($request) || $at < time() - self::MAX_AGE || $at > time() + 300) {
            return null;
        }

        return ['analytics' => ($parts['a'] ?? '') === '1', 'marketing' => ($parts['m'] ?? '') === '1', 'at' => $at];
    }

    public static function allows(string $group, ?Request $request = null): bool
    {
        return (bool) (self::choice($request)[$group] ?? false);
    }

    public static function needsAsking(?Request $request = null): bool
    {
        return self::choice($request) === null;
    }

    /**
     * The cookie value for a choice made now.
     */
    public static function encode(bool $analytics, bool $marketing, ?Request $request = null): string
    {
        return http_build_query(['v' => self::version($request), 'a' => $analytics ? 1 : 0, 'm' => $marketing ? 1 : 0, 't' => time()]);
    }

    public static function expires(): int
    {
        return time() + self::MAX_AGE;
    }

    /**
     * Tracking IDs the visitor has agreed to, and that are set in Settings.
     *
     * @return array{analytics?: string, marketing?: string}
     */
    public static function trackers(?Request $request = null): array
    {
        $trackers = [];
        $ga = setting('google_analytics_id');
        if (preg_match('/^G-[A-Z0-9]{4,20}$/', $ga) && self::allows('analytics', $request)) {
            $trackers['analytics'] = $ga;
        }
        $pixel = setting('meta_pixel_id');
        if (preg_match('/^\d{5,20}$/', $pixel) && self::allows('marketing', $request)) {
            $trackers['marketing'] = $pixel;
        }

        return $trackers;
    }

    /**
     * When the Cookie Policy last changed, such as "20261230142501".
     */
    public static function version(?Request $request = null): string
    {
        $request ??= App::instance()->request();
        if (self::$version !== null && self::$version[0] === $request) {
            return self::$version[1];
        }

        $page = Page::findByKey('cookies');
        $changed = (string) ($page['updated_at'] ?? $page['created_at'] ?? '');
        $version = $changed !== '' ? date('YmdHis', strtotime($changed) ?: 0) : '1';
        self::$version = [$request, $version];

        return $version;
    }
}
