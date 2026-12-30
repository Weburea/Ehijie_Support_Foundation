<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1;

use App\Models\Post;
use App\Resources\V1\PostResource;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

final class PostController extends ApiController
{
    public function index(Request $request): Response
    {
        $params = $this->params($request);
        $result = Post::paginate($params['page'], $params['per_page']);

        return $this->paged(
            PostResource::collection($result['items'], self::mediaFor($result['items'], 'image_id')),
            $result['total'],
            $params['page'],
            $params['per_page'],
        );
    }

    public function show(Request $request, string $slug): Response
    {
        $this->params($request);
        $post = Post::findPublishedBySlug(self::checkSlug($slug)) ?? throw new NotFoundException('No published story has this address.');

        return $this->single(PostResource::make($post, self::mediaFor([$post], 'image_id')));
    }
}
