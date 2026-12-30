<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\RateLimiter;
use Closure;
use Core\Exceptions\HttpException;
use Core\Middleware;
use Core\Request;
use Core\Response;

/**
 * Limits requests per visitor and address. In routes: "throttle:5,1" means
 * 5 requests a minute. Counts are kept in files under storage/cache/throttle.
 */
final class Throttle implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        $maxAttempts = max(1, (int) ($params[0] ?? 10));
        $decaySeconds = max(1, (int) ($params[1] ?? 1)) * 60;

        $record = RateLimiter::hit($request->ip() . '|' . $request->method() . '|' . $request->path(), $decaySeconds);

        if ($record['count'] > $maxAttempts) {
            throw new HttpException(429, 'Too many requests. Please wait a moment and try again.', [
                'Retry-After' => (string) max(1, $record['reset'] - time()),
            ]);
        }

        return $next($request);
    }
}
