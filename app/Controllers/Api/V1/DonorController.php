<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Models\Donor;
use App\Resources\V1\DonorResource;
use Core\Request;
use Core\Response;

/**
 * Donor records for the foundation's own systems. Needs a token with donors:read;
 * every use is recorded. Answers only once online giving is switched on.
 */
final class DonorController extends ApiController
{
    public function index(Request $request): Response
    {
        $params = $this->params($request);
        DonationController::switchedOn();

        $result = Donor::page($params['page'], $params['per_page']);

        return $this->paged(DonorResource::collection($result['items']), $result['total'], $params['page'], $params['per_page']);
    }
}
