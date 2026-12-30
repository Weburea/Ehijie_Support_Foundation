<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use App\Services\Seo;
use Core\Controller;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

final class GalleryController extends Controller
{
    public function index(Request $request): Response
    {
        // Each album with a few photos to preview, not counting its cover.
        $albums = array_map(static function (array $album): array {
            $album['previews'] = array_values(array_filter(
                Album::photos((int) $album['id'], 5),
                static fn (array $photo): bool => (int) $photo['id'] !== (int) $album['cover_id'],
            ));

            return $album;
        }, Album::published());

        return $this->view('pages/gallery/index', [
            'title' => 'Gallery',
            'description' => 'Photos from each outreach of the Ehijie Ebhodaghe Love Support Foundation.',
            'albums' => $albums,
            'covers' => Media::findMany(array_map('intval', array_column($albums, 'cover_id'))),
            'totalPhotos' => array_sum(array_map('intval', array_column($albums, 'photo_count'))),
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $album = Album::findPublishedBySlug($slug) ?? throw new NotFoundException();
        $videos = Album::videos((int) $album['id']);

        $schema = [];
        foreach ($videos as $video) {
            $schema[] = Seo::video($video, youtube_id((string) $video['video_url']), url('/gallery/' . $album['slug']), $album['description'] ?? null);
        }

        return $this->view('pages/gallery/show', [
            'title' => $album['title'],
            'description' => $album['seo_description'] ?: 'Photos from the ' . $album['title'] . '.',
            'seo' => [
                'title' => trim((string) ($album['seo_title'] ?? '')) ?: null,
                'image' => Media::find($album['cover_id'] !== null ? (int) $album['cover_id'] : null),
                'schema' => array_values(array_filter($schema)),
            ],
            'album' => $album,
            'photos' => Album::photos((int) $album['id']),
            'videos' => $videos,
            'event' => $album['event_id'] !== null ? Event::findPublishedById((int) $album['event_id']) : null,
        ]);
    }
}
