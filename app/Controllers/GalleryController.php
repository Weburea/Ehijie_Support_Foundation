<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use Core\Controller;
use Core\Exceptions\NotFoundException;
use Core\Request;
use Core\Response;

final class GalleryController extends Controller
{
    public function index(Request $request): Response
    {
        $albums = Album::published();

        return $this->view('pages/gallery/index', [
            'title' => 'Gallery',
            'description' => 'Photos from each outreach of the Ehijie Ebhodaghe Love Support Foundation.',
            'albums' => $albums,
            'covers' => Media::findMany(array_map('intval', array_column($albums, 'cover_id'))),
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $album = Album::findPublishedBySlug($slug) ?? throw new NotFoundException();

        return $this->view('pages/gallery/show', [
            'title' => $album['title'],
            'description' => $album['seo_description'] ?: 'Photos from the ' . $album['title'] . '.',
            'album' => $album,
            'photos' => Album::photos((int) $album['id']),
            'videos' => Album::videos((int) $album['id']),
            'event' => $album['event_id'] !== null ? Event::findPublishedById((int) $album['event_id']) : null,
        ]);
    }
}
