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

final class EventController extends Controller
{
    public function index(Request $request): Response
    {
        $upcoming = Event::upcoming();

        return $this->view('pages/events/index', [
            'title' => 'Events',
            'description' => 'Upcoming and past outreaches of the Ehijie Ebhodaghe Love Support Foundation.',
            'upcoming' => $upcoming,
            'past' => Event::past(),
            'initialTab' => $request->query('tab') === 'past' || $upcoming === [] ? 'past' : 'upcoming',
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $event = Event::findPublishedBySlug($slug) ?? throw new NotFoundException();
        $album = Album::forEvent((int) $event['id']);
        $imageId = $event['image_id'] ?? $album['cover_id'] ?? null;

        return $this->view('pages/events/show', [
            'title' => $event['title'],
            'description' => $event['seo_description'] ?: ($event['summary'] ?: $event['title']),
            'event' => $event,
            'image' => Media::find($imageId !== null ? (int) $imageId : null),
            'album' => $album,
            'photos' => $album !== null ? Album::photos((int) $album['id'], 6) : [],
            'isPast' => $event['status'] === 'completed' || strtotime((string) $event['starts_at']) < time(),
        ]);
    }

    /**
     * An .ics file that adds the event to the visitor's own calendar.
     */
    public function calendar(Request $request, string $slug): Response
    {
        $event = Event::findPublishedBySlug($slug) ?? throw new NotFoundException();

        $start = strtotime((string) $event['starts_at']) ?: time();
        $end = $event['ends_at'] !== null ? (strtotime((string) $event['ends_at']) ?: $start + 7200) : $start + 7200;
        $utc = static fn (int $time): string => gmdate('Ymd\THis\Z', $time);
        $text = static fn (string $value): string => addcslashes(str_replace(["\r\n", "\n"], '\\n', $value), ',;\\');
        $allDay = (int) $event['time_confirmed'] === 0;

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Ehijie Ebhodaghe Love Support Foundation//Events//EN',
            'BEGIN:VEVENT',
            'UID:event-' . $event['id'] . '@' . (parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost'),
            'DTSTAMP:' . $utc(time()),
            $allDay ? 'DTSTART;VALUE=DATE:' . date('Ymd', $start) : 'DTSTART:' . $utc($start),
            $allDay ? 'DTEND;VALUE=DATE:' . date('Ymd', $start + 86400) : 'DTEND:' . $utc($end),
            'SUMMARY:' . $text((string) $event['title']),
            'LOCATION:' . $text(event_place($event)),
            'URL:' . url('/events/' . $event['slug']),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return new Response(implode("\r\n", $lines) . "\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $event['slug'] . '.ics"',
        ]);
    }
}
