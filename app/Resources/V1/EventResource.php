<?php

declare(strict_types=1);

namespace App\Resources\V1;

/**
 * An event. A time or venue the foundation has not confirmed is never sent:
 * "time_confirmed" and "venue" say what is known, as on the website.
 */
final class EventResource extends Resource
{
    public static function make(array $row, array $media = []): array
    {
        $timeConfirmed = (int) ($row['time_confirmed'] ?? 0) === 1;
        $venueConfirmed = (int) ($row['venue_confirmed'] ?? 0) === 1;
        $startsAt = (string) $row['starts_at'];

        return [
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'summary' => self::text($row['summary'] ?? null),
            'body' => self::html($row['body'] ?? null),
            'status' => (string) $row['status'],
            'starts_on' => self::date($startsAt),
            'starts_at' => $timeConfirmed ? self::dateTime($startsAt) : null,
            'ends_at' => $timeConfirmed ? self::dateTime($row['ends_at'] ?? null) : null,
            'time_confirmed' => $timeConfirmed,
            'venue' => $venueConfirmed ? self::text($row['venue'] ?? null) : null,
            'address' => self::text($row['address'] ?? null),
            'venue_confirmed' => $venueConfirmed,
            'program' => ! empty($row['program_slug']) ? ['slug' => (string) $row['program_slug'], 'title' => (string) $row['program_title']] : null,
            'image' => self::image($row['image_id'] ?? null, $media),
            'url' => url('/events/' . $row['slug']),
        ];
    }
}
