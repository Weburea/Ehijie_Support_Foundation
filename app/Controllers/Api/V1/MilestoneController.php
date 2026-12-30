<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Models\Milestone;
use App\Resources\V1\MilestoneResource;
use Core\Request;
use Core\Response;

/**
 * The Recent work timeline, oldest first, as on the website.
 */
final class MilestoneController extends ApiController
{
    public function index(Request $request): Response
    {
        $params = $this->params($request);
        $all = Milestone::timeline();
        $rows = self::slice($all, $params['page'], $params['per_page']);

        return $this->paged(
            MilestoneResource::collection($rows, self::mediaFor($rows, 'image_id', 'album_cover_id')),
            count($all),
            $params['page'],
            $params['per_page'],
        );
    }
}
