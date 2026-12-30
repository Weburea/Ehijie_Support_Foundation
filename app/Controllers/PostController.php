<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Services\Seo;
use App\Services\ShareImage;
use Core\Controller;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

final class PostController extends Controller
{
    private const PER_PAGE = 9;

    public function index(Request $request): Response
    {
        $category = null;
        $slug = $request->query('category');
        if (is_string($slug) && $slug !== '') {
            $category = Category::findBySlug($slug) ?? throw new NotFoundException();
        }

        $page = max(1, (int) $request->query('page', 1));
        $result = Post::paginate($page, self::PER_PAGE, $category !== null ? (int) $category['id'] : null);

        return $this->view('pages/news/index', [
            'title' => $category !== null ? $category['name'] : 'News and stories',
            'description' => 'Announcements, activities and community stories from the foundation.',
            'posts' => $result['items'],
            'images' => Media::findMany(array_map('intval', array_column($result['items'], 'image_id'))),
            'categories' => Category::withPosts(),
            'category' => $category,
            'page' => $page,
            'pages' => (int) ceil($result['total'] / self::PER_PAGE),
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $post = Post::findPublishedBySlug($slug) ?? throw new NotFoundException();
        $image = Media::find($post['image_id'] !== null ? (int) $post['image_id'] : null);
        $seo = Seo::item($post, $image) + [
            'type' => 'article',
            'published' => $post['published_at'],
            'modified' => $post['updated_at'] ?? $post['published_at'],
        ];
        $seo['schema'] = [Seo::article($post, ShareImage::fromMedia($seo['image'] ?? null))];

        return $this->view('pages/news/show', [
            'title' => $post['title'],
            'description' => $post['seo_description'] ?: ($post['excerpt'] ?: $post['title']),
            'seo' => $seo,
            'post' => $post,
            'image' => $image,
            'related' => Post::related((int) $post['id'], $post['category_id'] !== null ? (int) $post['category_id'] : null),
        ]);
    }
}
