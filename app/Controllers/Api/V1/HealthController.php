<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use Core\Request;
use Core\Response;

/**
 * A quick check that the API answers, for testing a connection.
 */
final class HealthController extends ApiController
{
    public function show(Request $request): Response
    {
        $this->params($request);

        return Response::json(['data' => ['status' => 'ok', 'version' => 'v1', 'time' => date(DATE_ATOM)]], 200, ['Cache-Control' => 'no-store']);
    }
}
