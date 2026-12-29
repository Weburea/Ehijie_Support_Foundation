<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\Turnstile;
use Closure;
use Core\Middleware;
use Core\Request;
use Core\Response;

/**
 * Browser protection headers on every response.
 */
final class SecurityHeaders implements Middleware
{
    private const CSP = [
        "default-src 'self'",
        "script-src 'self'",
        "style-src 'self'",
        "img-src 'self' data:",
        "font-src 'self'",
        "connect-src 'self'",
        "media-src 'self'",
        'frame-src https://www.youtube-nocookie.com',
        "frame-ancestors 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        "object-src 'none'",
    ];

    /**
     * The policy, opened to Cloudflare only while Turnstile is switched on.
     */
    private static function policy(): string
    {
        $policy = self::CSP;
        if (Turnstile::enabled()) {
            $cloudflare = 'https://challenges.cloudflare.com';
            $policy[1] .= ' ' . $cloudflare;
            $policy[7] .= ' ' . $cloudflare;
        }

        return implode('; ', $policy);
    }

    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        $response = $next($request);

        $headers = [
            'Content-Security-Policy' => self::policy(),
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
