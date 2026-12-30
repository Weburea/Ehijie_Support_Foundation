<?php

declare(strict_types=1);

namespace App\Middleware;

use Closure;
use Core\Middleware;
use Core\Request;
use Core\Response;

/**
 * Browser access to the API from other websites. A browser sends an Origin
 * header; it is refused unless that website is listed in Settings (or is this
 * site). Apps and servers send no Origin, so they are not affected.
 */
final class ApiCors implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        if (! str_starts_with($request->path(), '/api/')) {
            return $next($request);
        }

        $origin = $request->header('origin');
        if ($origin === null || $origin === '') {
            return $next($request);
        }

        if (! self::allowed($origin)) {
            return Response::json(
                ['error' => ['code' => 'forbidden', 'message' => 'Browser access from this website is not allowed.']],
                403,
                ['Vary' => 'Origin'],
            );
        }

        $headers = [
            'Access-Control-Allow-Origin' => self::normalise($origin),
            'Vary' => 'Origin',
        ];

        // The browser's check before the real request.
        if ($request->method() === 'OPTIONS') {
            return new Response('', 204, $headers + [
                'Access-Control-Allow-Methods' => 'GET, OPTIONS',
                'Access-Control-Allow-Headers' => 'Authorization, Content-Type',
                'Access-Control-Max-Age' => '600',
            ]);
        }

        $response = $next($request);
        foreach ($headers as $name => $value) {
            $response->setHeader($name, $value);
        }
        $response->setHeader('Access-Control-Expose-Headers', 'X-RateLimit-Limit, X-RateLimit-Remaining, Retry-After');

        return $response;
    }

    private static function allowed(string $origin): bool
    {
        $origin = self::normalise($origin);
        $list = preg_split('/[\s,]+/', (string) setting('api_allowed_origins', '')) ?: [];
        $list[] = (string) config('app.url');

        foreach ($list as $entry) {
            if ($entry !== '' && self::normalise($entry) === $origin) {
                return true;
            }
        }

        return false;
    }

    /**
     * "https://Example.org/path" => "https://example.org". Ports are kept.
     */
    private static function normalise(string $url): string
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return '';
        }

        return strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }
}
