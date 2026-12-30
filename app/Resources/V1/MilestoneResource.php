<?php

declare(strict_types=1);

namespace App\Resources\V1;

use App\Models\Milestone;

/**
 * A timeline entry. "date_precision" says whether the day, only the month,
 * or only the year is known; "date_label" is the date as the website shows it.
 */
final class MilestoneResource extends Resource
{
    public static function make(array $row, array $media = []): array
    {
        $precision = (string) ($row['date_precision'] ?? 'day');

        return [
            'title' => (string) $row['title'],
            'description' => self::text($row['description'] ?? null),
            'happened_on' => self::date($row['happened_on'] ?? null),
            'date_precision' => $precision,
            'date_label' => Milestone::formatDate((string) $row['happened_on'], $precision),
            'location' => self::text($row['location'] ?? null),
            'image' => self::image($row['image_id'] ?? $row['album_cover_id'] ?? null, $media),
            'album_url' => ! empty($row['album_slug']) ? url('/gallery/' . $row['album_slug']) : null,
        ];
    }
}
