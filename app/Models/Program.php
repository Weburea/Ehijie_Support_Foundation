<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Crud;
use Core\Model;

final class Program extends Model
{
    use Crud;

    public const TABLE = 'programs';

    public const SEARCH = 'title';

    /** Labels shown to visitors, so planned work is never presented as done. */
    public const STATUS_LABELS = [
        'active' => 'Active',
        'yearly' => 'Active, yearly',
        'planned' => 'Planned',
        'to_confirm' => 'Status to be confirmed',
    ];

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? 'Planned';
    }

    /**
     * Published programs with their pillar's title and slug.
     *
     * @return list<array<string, mixed>>
     */
    public static function published(): array
    {
        return static::select(
            'SELECT p.*, s.title AS service_title, s.slug AS service_slug
             FROM programs p JOIN services s ON s.id = p.service_id
             WHERE p.is_published = 1 AND s.is_published = 1
             ORDER BY s.sort_order, p.sort_order, p.id'
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function forService(int $serviceId): array
    {
        return static::select(
            'SELECT * FROM programs WHERE service_id = ? AND is_published = 1 ORDER BY sort_order, id',
            [$serviceId],
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function featured(int $limit = 3): array
    {
        return static::select(
            'SELECT p.*, s.title AS service_title, s.slug AS service_slug
             FROM programs p JOIN services s ON s.id = p.service_id
             WHERE p.is_published = 1 AND p.is_featured = 1
             ORDER BY p.sort_order LIMIT ' . max(1, $limit)
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findPublishedBySlug(string $slug): ?array
    {
        return static::first(
            'SELECT p.*, s.title AS service_title, s.slug AS service_slug
             FROM programs p JOIN services s ON s.id = p.service_id
             WHERE p.slug = ? AND p.is_published = 1',
            [$slug],
        );
    }

    public static function setImage(string $slug, int $mediaId): void
    {
        static::execute('UPDATE programs SET image_id = ? WHERE slug = ?', [$mediaId, $slug]);
    }
}
