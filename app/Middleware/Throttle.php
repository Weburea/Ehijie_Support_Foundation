<?php

declare(strict_types=1);

namespace App\Middleware;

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

        $dir = base_path('storage/cache/throttle');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $file = $dir . '/' . sha1($request->ip() . '|' . $request->method() . '|' . $request->path());
        $handle = fopen($file, 'c+');
        if ($handle === false) {
            return $next($request);
        }

        try {
            flock($handle, LOCK_EX);
            $record = json_decode((string) stream_get_contents($handle), true);
            $now = time();

            if (! is_array($record) || ($record['reset'] ?? 0) <= $now) {
                $record = ['count' => 0, 'reset' => $now + $decaySeconds];
            }
            $record['count']++;

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($record));
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        if ($record['count'] > $maxAttempts) {
            throw new HttpException(429, 'Too many requests. Please wait a moment and try again.', [
                'Retry-After' => (string) max(1, $record['reset'] - $now),
            ]);
        }

        return $next($request);
    }
}
