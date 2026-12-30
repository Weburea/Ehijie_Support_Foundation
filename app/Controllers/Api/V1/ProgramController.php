<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Models\Program;
use App\Resources\V1\ProgramResource;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

final class ProgramController extends ApiController
{
    public function index(Request $request): Response
    {
        $params = $this->params($request);
        $all = Program::published();
        $rows = self::slice($all, $params['page'], $params['per_page']);

        return $this->paged(ProgramResource::collection($rows, self::mediaFor($rows, 'image_id')), count($all), $params['page'], $params['per_page']);
    }

    public function show(Request $request, string $slug): Response
    {
        $this->params($request);
        $program = Program::findPublishedBySlug(self::checkSlug($slug)) ?? throw new NotFoundException('No published program has this address.');

        return $this->single(ProgramResource::make($program, self::mediaFor([$program], 'image_id')));
    }
}
