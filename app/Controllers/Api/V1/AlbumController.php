<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Models\Album;
use App\Resources\V1\AlbumResource;
use Core\Request;
use Core\Response;

final class AlbumController extends ApiController
{
    public function index(Request $request): Response
    {
        $params = $this->params($request);
        $all = Album::published();
        $rows = self::slice($all, $params['page'], $params['per_page']);

        return $this->paged(AlbumResource::collection($rows, self::mediaFor($rows, 'cover_id')), count($all), $params['page'], $params['per_page']);
    }
}
