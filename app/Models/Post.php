<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Crud;
use Core\Model;

/**
 * News. A post is public once published_at is set and not in the future.
 */
final class Post extends Model
{
    use Crud;

    public const TABLE = 'posts';

    public const SEARCH = 'title';

    private const COLUMNS = 'p.*, c.name AS category_name, c.slug AS category_slug, u.name AS author_name';

    private const FROM = 'FROM posts p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN users u ON u.id = p.author_id';

    /** Whether any story is published yet. The News menu link waits for the first one. */
    public static function anyPublished(): bool
    {
        return static::first('SELECT 1 AS found FROM posts WHERE published_at IS NOT NULL AND published_at <= ? LIMIT 1', [date('Y-m-d H:i:s')]) !== null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function latest(int $limit = 3): array
    {
        return static::select(
            'SELECT ' . self::COLUMNS . ' ' . self::FROM . '
             WHERE p.published_at IS NOT NULL AND p.published_at <= ?
             ORDER BY p.published_at DESC LIMIT ' . max(1, $limit),
            [date('Y-m-d H:i:s')],
        );
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function paginate(int $page, int $perPage, ?int $categoryId = null): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $where = 'p.published_at IS NOT NULL AND p.published_at <= ?';
        $params = [date('Y-m-d H:i:s')];

        if ($categoryId !== null) {
            $where .= ' AND p.category_id = ?';
            $params[] = $categoryId;
        }

        $total = (int) (static::first('SELECT COUNT(*) AS n FROM posts p WHERE ' . $where, $params)['n'] ?? 0);
        $items = static::select(
            'SELECT ' . self::COLUMNS . ' ' . self::FROM . ' WHERE ' . $where
            . ' ORDER BY p.published_at DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage),
            $params,
        );

        return ['items' => $items, 'total' => $total];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findPublishedBySlug(string $slug): ?array
    {
        return static::first(
            'SELECT ' . self::COLUMNS . ' ' . self::FROM . '
             WHERE p.slug = ? AND p.published_at IS NOT NULL AND p.published_at <= ?',
            [$slug, date('Y-m-d H:i:s')],
        );
    }

    /**
     * Other published posts in the same category.
     *
     * @return list<array<string, mixed>>
     */
    public static function related(int $postId, ?int $categoryId, int $limit = 3): array
    {
        return static::select(
            'SELECT ' . self::COLUMNS . ' ' . self::FROM . '
             WHERE p.id <> ? AND p.published_at IS NOT NULL AND p.published_at <= ?
             ORDER BY (p.category_id <=> ?) DESC, p.published_at DESC LIMIT ' . max(1, $limit),
            [$postId, date('Y-m-d H:i:s'), $categoryId],
        );
    }

    /**
     * Every published story's address and last change, for the sitemap.
     *
     * @return list<array{slug: string, updated_at: ?string, created_at: string}>
     */
    public static function forSitemap(): array
    {
        return static::select(
            'SELECT slug, updated_at, created_at FROM posts WHERE published_at IS NOT NULL AND published_at <= ? ORDER BY published_at DESC',
            [date('Y-m-d H:i:s')],
        );
    }
}
