<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Crud;
use Core\Model;

/**
 * The two pillars.
 */
final class Service extends Model
{
    use Crud;

    public const TABLE = 'services';

    public const SEARCH = 'title';

    /**
     * @return list<array<string, mixed>>
     */
    public static function published(): array
    {
        return static::select('SELECT * FROM services WHERE is_published = 1 ORDER BY sort_order, id');
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findPublishedBySlug(string $slug): ?array
    {
        return static::first('SELECT * FROM services WHERE slug = ? AND is_published = 1', [$slug]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM services WHERE id = ?', [$id]);
    }
}
