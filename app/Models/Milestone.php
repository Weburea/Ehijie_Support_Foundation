<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Crud;
use Core\Model;

/**
 * Entries on the Recent work timeline.
 */
final class Milestone extends Model
{
    use Crud;

    public const TABLE = 'milestones';

    public const SEARCH = 'title';

    /**
     * Featured entries, oldest first, so the timeline reads left to right.
     *
     * @return list<array<string, mixed>>
     */
    public static function timeline(): array
    {
        return static::select(
            'SELECT m.*, a.slug AS album_slug, a.cover_id AS album_cover_id FROM milestones m
             LEFT JOIN albums a ON a.id = m.album_id AND a.is_published = 1
             WHERE m.is_featured = 1 ORDER BY m.happened_on, m.sort_order'
        );
    }

    /**
     * "18 December 2026", "December 2024" or "2024", depending on what is known.
     */
    public static function formatDate(string $date, string $precision): string
    {
        $time = strtotime($date) ?: time();

        return match ($precision) {
            'year' => date('Y', $time),
            'month' => date('F Y', $time),
            default => date('j F Y', $time),
        };
    }
}
