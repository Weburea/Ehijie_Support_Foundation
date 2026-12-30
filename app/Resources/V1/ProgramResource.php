<?php

declare(strict_types=1);

namespace App\Resources\V1;

use App\Models\Program;

final class ProgramResource extends Resource
{
    public static function make(array $row, array $media = []): array
    {
        return [
            'slug' => (string) $row['slug'],
            'title' => (string) $row['title'],
            'tagline' => self::text($row['tagline'] ?? null),
            'summary' => self::text($row['summary'] ?? null),
            'body' => self::html($row['body'] ?? null),
            'status' => (string) $row['status'],
            'status_label' => Program::statusLabel((string) $row['status']),
            'location' => self::text($row['location'] ?? null),
            'started_on' => self::date($row['started_at'] ?? null),
            'ended_on' => self::date($row['ended_at'] ?? null),
            'is_featured' => (bool) $row['is_featured'],
            'pillar' => isset($row['service_slug']) ? ['slug' => (string) $row['service_slug'], 'title' => (string) $row['service_title']] : null,
            'image' => self::image($row['image_id'] ?? null, $media),
            'url' => url('/programs/' . $row['slug']),
        ];
    }
}
