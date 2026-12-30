<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\AdminAuth;
use Closure;
use Core\Exceptions\HttpException;
use Core\Middleware;
use Core\Request;
use Core\Response;

/**
 * Limits an admin page to some roles. In routes: "role:owner" or "role:owner,editor".
 * Always placed after "auth".
 */
final class Role implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        if (! AdminAuth::hasRole($params)) {
            throw new HttpException(403, 'You do not have access to this page.');
        }

        return $next($request);
    }
}
