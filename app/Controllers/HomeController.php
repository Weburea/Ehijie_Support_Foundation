<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Album;
use App\Models\Event;
use App\Models\ImpactStat;
use App\Models\Media;
use App\Models\Milestone;
use App\Models\Page;
use App\Models\Post;
use App\Models\Program;
use App\Models\Service;
use App\Services\Seo;
use Core\Controller;
use Core\Request;
use Core\Response;

final class HomeController extends Controller
{
    public function index(Request $request): Response
    {
        $row = Page::findByKey('home') ?? [];
        $page = $row['fields'] ?? [];
        $about = Page::fields('about');

        $pillars = array_map(static function (array $service): array {
            $service['programs'] = Program::forService((int) $service['id']);

            return $service;
        }, Service::published());

        $timeline = Milestone::timeline();

        // With no event scheduled, the section shows the latest outreach instead.
        $nextEvent = Event::next();
        $latestEvent = $nextEvent === null ? Event::latestPast() : null;
        $shownEvent = $nextEvent ?? $latestEvent;
        $eventAlbum = $shownEvent !== null ? Album::forEvent((int) $shownEvent['id']) : null;

        $whoIds = array_map('intval', (array) ($page['who_images'] ?? []));
        $slideIds = array_map('intval', (array) ($page['widows_heart_slides'] ?? []));

        $media = Media::findMany(array_merge(
            [$page['widows_heart_image'] ?? null, $page['get_involved_image'] ?? null],
            $whoIds,
            $slideIds,
            array_column($timeline, 'album_cover_id'),
            [$shownEvent['image_id'] ?? null, $eventAlbum['cover_id'] ?? null],
        ));
        $find = static fn (mixed $id): ?array => $id === null ? null : ($media[(int) $id] ?? null);

        return $this->view('pages/home', [
            'description' => ($row['seo_description'] ?? '') ?: 'The Ehijie Ebhodaghe Love Support Foundation supports widows, orphans, vulnerable children and low-income families in Nigeria, and trains young Africans in digital skills.',
            'seo' => Seo::item($row, $find($page['widows_heart_image'] ?? null)),
            'page' => $page,
            'whoImages' => array_values(array_filter(array_map($find, $whoIds))),
            'widowsSlides' => array_values(array_filter(array_map($find, $slideIds))),
            'values' => array_slice(array_column($about['values'] ?? [], 0), 0, 6),
            // The first line of the Divine Vision, which links to the full text on About.
            'calling' => is_string($about['divine_vision'][0] ?? null) ? $about['divine_vision'][0] : '',
            'widowsHeartImage' => $find($page['widows_heart_image'] ?? null),
            'getInvolvedImage' => $find($page['get_involved_image'] ?? null),
            'pillars' => $pillars,
            'timeline' => $timeline,
            'timelineMedia' => $media,
            'impact' => ImpactStat::published(),
            'nextEvent' => $nextEvent,
            'latestEvent' => $latestEvent,
            'eventAlbum' => $eventAlbum,
            'eventImage' => $find($shownEvent['image_id'] ?? null) ?? $find($eventAlbum['cover_id'] ?? null),
            // Skip photos already shown higher up the page.
            'photos' => Album::recentPhotos(6, array_map('intval', array_keys($media))),
            'video' => Album::featuredVideo(),
            'posts' => Post::latest(3),
        ]);
    }
}
