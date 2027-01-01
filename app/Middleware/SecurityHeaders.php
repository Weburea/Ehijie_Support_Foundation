<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\Consent;
use App\Services\Turnstile;
use Closure;
use Core\Middleware;
use Core\Request;
use Core\Response;
use Throwable;

/**
 * Browser protection headers on every response.
 */
final class SecurityHeaders implements Middleware
{
    private const CSP = [
        'default-src' => ["'self'"],
        'script-src' => ["'self'"],
        'style-src' => ["'self'"],
        'img-src' => ["'self'", 'data:'],
        'font-src' => ["'self'"],
        'connect-src' => ["'self'"],
        'media-src' => ["'self'"],
        'frame-src' => ['https://www.youtube-nocookie.com'],
        'frame-ancestors' => ["'none'"],
        'base-uri' => ["'self'"],
        'form-action' => ["'self'"],
        'object-src' => ["'none'"],
    ];

    /** Opened only for visitors who accepted that group, and only when its ID is set. */
    private const TRACKERS = [
        'analytics' => [
            'script-src' => ['https://www.googletagmanager.com'],
            'img-src' => ['https://*.google-analytics.com', 'https://*.googletagmanager.com'],
            'connect-src' => ['https://*.google-analytics.com', 'https://*.analytics.google.com', 'https://*.googletagmanager.com'],
        ],
        'marketing' => [
            'script-src' => ['https://connect.facebook.net'],
            'img-src' => ['https://www.facebook.com'],
            'connect-src' => ['https://www.facebook.com', 'https://connect.facebook.net'],
        ],
    ];

    /**
     * The policy, opened to Cloudflare only while Turnstile is switched on, and to
     * analytics or the Meta Pixel only after the visitor's consent.
     */
    private static function policy(Request $request): string
    {
        $policy = self::CSP;
        // Admin pages show email previews from this site in a frame.
        if (str_starts_with($request->path(), '/' . trim((string) config('app.admin_path', 'manage'), '/') . '/')) {
            $policy['frame-src'][] = "'self'";
        }
        if (Turnstile::enabled()) {
            $policy['script-src'][] = 'https://challenges.cloudflare.com';
            $policy['frame-src'][] = 'https://challenges.cloudflare.com';
        }

        if (! str_starts_with($request->path(), '/api/')) {
            try {
                $trackers = Consent::trackers($request);
            } catch (Throwable) {
                $trackers = []; // Without the database, nothing extra is allowed.
            }
            foreach (array_keys($trackers) as $group) {
                foreach (self::TRACKERS[$group] as $directive => $sources) {
                    array_push($policy[$directive], ...$sources);
                }
            }
        }

        $parts = [];
        foreach ($policy as $directive => $sources) {
            $parts[] = $directive . ' ' . implode(' ', $sources);
        }

        return implode('; ', $parts);
    }

    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        $response = $next($request);

        $headers = [
            'Content-Security-Policy' => self::policy($request),
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if ($response->header($name) === null) {
                $response->setHeader($name, $value);
            }
        }

        return $response;
    }
}
