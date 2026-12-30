<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Models\Event;
use App\Resources\V1\EventResource;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

final class EventController extends ApiController
{
    /**
     * ?when=upcoming (soonest first) or ?when=past (newest first). Without it, all events, newest first.
     */
    public function index(Request $request): Response
    {
        $params = $this->params($request, ['when' => 'nullable|in:upcoming,past']);
        $result = Event::apiPage($params['when'] ?? null, $params['page'], $params['per_page']);

        return $this->paged(
            EventResource::collection($result['items'], self::mediaFor($result['items'], 'image_id')),
            $result['total'],
            $params['page'],
            $params['per_page'],
        );
    }

    public function show(Request $request, string $slug): Response
    {
        $this->params($request);
        $event = Event::findPublishedBySlug(self::checkSlug($slug)) ?? throw new NotFoundException('No published event has this address.');

        return $this->single(EventResource::make($event, self::mediaFor([$event], 'image_id')));
    }
}
