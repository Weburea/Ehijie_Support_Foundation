<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Models\Donation;
use App\Resources\V1\DonationResource;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

/**
 * Donations for the foundation's own records. Needs a token with donations:read,
 * and answers only once online giving is switched on (FEATURE_DONATIONS).
 */
final class DonationController extends ApiController
{
    public function index(Request $request): Response
    {
        $params = $this->params($request, [
            'status' => 'nullable|in:' . implode(',', Donation::STATUSES),
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);
        self::switchedOn();

        $result = Donation::page($params['page'], $params['per_page'], [
            'status' => $params['status'] ?? null,
            'from' => $params['from'] ?? null,
            'to' => $params['to'] ?? null,
        ]);

        return $this->paged(DonationResource::collection($result['items']), $result['total'], $params['page'], $params['per_page']);
    }

    public static function switchedOn(): void
    {
        if (! config('features.donations')) {
            throw new NotFoundException('Donation records are available once online giving starts.');
        }
    }
}
