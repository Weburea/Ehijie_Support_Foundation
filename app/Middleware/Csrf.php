<?php

declare(strict_types=1);

namespace App\Middleware;

use Closure;
use Core\Exceptions\HttpException;
use Core\Middleware;
use Core\Request;
use Core\Response;
use Core\Session;

/**
 * Refuses any site or admin form post that does not carry this session's token.
 */
final class Csrf implements Middleware
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS'];

    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        if (in_array($request->method(), self::SAFE_METHODS, true)) {
            return $next($request);
        }

        $sent = $request->input('_token') ?? $request->header('X-CSRF-TOKEN');
        $expected = Session::get('_token');

        if (! is_string($sent) || ! is_string($expected) || $expected === '' || ! hash_equals($expected, $sent)) {
            throw new HttpException(419, 'This page has expired. Please go back, refresh and try again.');
        }

        return $next($request);
    }
}
