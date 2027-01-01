<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Album;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Media;
use App\Requests\EventRegistrationRequest;
use App\Services\FormGuard;
use App\Services\Mailer;
use App\Services\Seo;
use App\Services\ShareImage;
use Core\Controller;
use Core\Exceptions\NotFoundException;
use Core\Exceptions\ValidationException;
use Core\Request;
use Core\Response;
use Core\Session;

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
        $image = Media::find($imageId !== null ? (int) $imageId : null);
        $seo = Seo::item($event, $image);
        $seo['schema'] = [Seo::event($event, ShareImage::fromMedia($seo['image'] ?? null))];

        return $this->view('pages/events/show', [
            'title' => $event['title'],
            'description' => $event['seo_description'] ?: ($event['summary'] ?: $event['title']),
            'seo' => $seo,
            'event' => $event,
            'image' => $image,
            'album' => $album,
            'photos' => $album !== null ? Album::photos((int) $album['id'], 6) : [],
            'isPast' => $event['status'] === 'completed' || strtotime((string) $event['starts_at']) < time(),
            'registrationOpen' => self::registrationOpen($event),
        ]);
    }

    /**
     * Event sign-up. Switched off unless FEATURE_EVENT_REGISTRATION is true and the
     * event is upcoming with registration open.
     */
    public function register(Request $request, string $slug): Response
    {
        $event = Event::findPublishedBySlug($slug) ?? throw new NotFoundException();
        if (! self::registrationOpen($event)) {
            throw new NotFoundException();
        }

        $back = '/events/' . $event['slug'] . '#register';
        if (FormGuard::isSpam($request)) {
            Session::flash('status', 'Thank you. You are registered.');

            return $this->redirect($back, 303);
        }

        $data = (new EventRegistrationRequest($request))->validated();

        if (EventRegistration::findFor((int) $event['id'], $data['email']) !== null) {
            Session::flash('status', 'You are already registered for this event. We look forward to seeing you.');

            return $this->redirect($back, 303);
        }

        $capacity = $event['capacity'] !== null ? (int) $event['capacity'] : null;
        if ($capacity !== null && EventRegistration::placesTaken((int) $event['id']) + (int) $data['guests'] > $capacity) {
            throw new ValidationException(['guests' => 'Sorry, there are not enough places left for that many people.'], $request->all(), 'register');
        }

        EventRegistration::create((int) $event['id'], $data['name'], $data['email'], $data['phone'], (int) $data['guests']);

        $id = Mailer::queue($data['email'], $data['name'], 'You are registered: ' . $event['title'], 'visitor-confirmation', [
            'name' => $data['name'],
            'intro' => 'Thank you for registering. We look forward to seeing you.',
            'rows' => ['Event' => (string) $event['title'], 'When' => event_date($event), 'Where' => event_place($event), 'People' => (string) $data['guests']],
        ]);
        Mailer::sendDue([$id]);

        Session::flash('status', 'Thank you. You are registered, and we have emailed you the details.');

        return $this->redirect($back, 303);
    }

    /**
     * @param array<string, mixed> $event
     */
    public static function registrationOpen(array $event): bool
    {
        return (bool) config('features.event_registration')
            && (int) $event['registration_open'] === 1
            && $event['status'] === 'scheduled'
            && strtotime((string) $event['starts_at']) > time();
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
