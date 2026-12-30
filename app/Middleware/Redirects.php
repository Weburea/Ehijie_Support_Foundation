<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Models\Redirect;
use Closure;
use Core\ErrorHandler;
use Core\Middleware;
use Core\Request;
use Core\Response;
use Throwable;

/**
 * When a page is not found, check whether its address moved (see the redirects
 * table) and send the visitor on with a permanent redirect.
 */
final class Redirects implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$params): Response
    {
        $response = $next($request);

        if ($response->status() !== 404 || ! in_array($request->method(), ['GET', 'HEAD'], true) || str_starts_with($request->path(), '/api/')) {
            return $response;
        }

        try {
            $redirect = Redirect::forPath($request->path());
        } catch (Throwable $e) {
            ErrorHandler::log($e);

            return $response;
        }

        if ($redirect === null) {
            return $response;
        }

        $query = $request->query();

        return Response::redirect(url((string) $redirect['to_path']) . ($query !== [] ? '?' . http_build_query($query) : ''), (int) $redirect['status_code'] ?: 301);
    }
}
