<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Models\ApiToken as Token;
use App\Services\RateLimiter;
use Closure;
use Core\Exceptions\HttpException;
use Core\Middleware;
use Core\Request;
use Core\Response;

/**
 * API access. In routes: "api" for public addresses (a token is optional and
 * raises the limit), or "api:donors:read" for addresses that need that ability.
 *
 * Limits: 60 requests a minute for each visitor without a token, 120 for each token.
 * Each use of donor or donation data is recorded with the token, time and address.
 */
final class ApiToken implements Middleware
{
    private const PUBLIC_LIMIT = 60;

    private const TOKEN_LIMIT = 120;

    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        $ability = $params[0] ?? null;
        $plain = self::bearer($request);
        $token = $plain !== null ? Token::findByPlain($plain) : null;
        if ($token !== null && ! Token::isUsable($token)) {
            $token = null;
        }

        // Wrong or missing tokens count against the visitor's own limit, so guessing is slow.
        [$key, $limit] = $token !== null
            ? ['api-token|' . $token['id'], self::TOKEN_LIMIT]
            : ['api-ip|' . $request->ip(), self::PUBLIC_LIMIT];
        $record = RateLimiter::hit($key, 60);
        $limitHeaders = [
            'X-RateLimit-Limit' => (string) $limit,
            'X-RateLimit-Remaining' => (string) max(0, $limit - $record['count']),
        ];
        if ($record['count'] > $limit) {
            throw new HttpException(429, 'Too many requests. Please wait a minute and try again.', $limitHeaders + [
                'Retry-After' => (string) max(1, $record['reset'] - time()),
            ]);
        }

        if ($plain !== null && $token === null) {
            throw new HttpException(401, 'This token is not valid. It may be mistyped, expired or revoked.', ['WWW-Authenticate' => 'Bearer']);
        }
        if ($ability !== null && $token === null) {
            throw new HttpException(401, 'This address needs a token. Send it as "Authorization: Bearer <token>".', ['WWW-Authenticate' => 'Bearer']);
        }
        if ($ability !== null && ! in_array($ability, (array) $token['abilities'], true)) {
            throw new HttpException(403, 'This token cannot read ' . self::subject($ability) . '.');
        }

        if ($token !== null) {
            Token::touch((int) $token['id']);
            if ($ability !== null && in_array($ability, Token::LOGGED, true)) {
                $query = $request->query();
                Token::logAccess((int) $token['id'], $request->path() . ($query !== [] ? '?' . http_build_query($query) : ''));
            }
        }

        $response = $next($request);
        foreach ($limitHeaders as $name => $value) {
            $response->setHeader($name, $value);
        }
        $response->setHeader('Vary', 'Authorization, Origin');
        if ($response->header('Cache-Control') === null) {
            // Public content may be cached for a minute; anything read with a token is private.
            $response->setHeader('Cache-Control', $token === null && $response->status() === 200 ? 'public, max-age=60' : 'private, no-store');
        }

        return $response;
    }

    private static function bearer(Request $request): ?string
    {
        $header = trim((string) $request->header('authorization', ''));

        return preg_match('/^Bearer\s+(\S+)$/i', $header, $m) ? $m[1] : ($header !== '' ? $header : null);
    }

    /**
     * "donors:read" => "donors".
     */
    private static function subject(string $ability): string
    {
        return match ($ability) {
            'content:read' => 'content',
            default => explode(':', $ability)[0],
        };
    }
}
