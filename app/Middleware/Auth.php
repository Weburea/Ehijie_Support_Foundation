<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Services\AdminAuth;
use Closure;
use Core\Middleware;
use Core\Request;
use Core\Response;

/**
 * Admin pages need a signed-in person who has passed the two-factor step.
 * Everyone else is sent to the sign-in page.
 */
final class Auth implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        if (AdminAuth::user() === null) {
            if (AdminAuth::timedOut()) {
                \Core\Session::flash('status', 'You were signed out after a while without activity. Please sign in again.');
            }

            return Response::redirect(url(config('app.admin_path') . '/login'), 302);
        }

        $response = $next($request);

        // Admin pages are private: never cache them or list them in search engines.
        $response->setHeader('Cache-Control', 'no-store, private');
        $response->setHeader('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
