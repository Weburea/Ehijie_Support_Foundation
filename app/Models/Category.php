<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

final class Category extends Model
{
    /**
     * Categories that have at least one published post.
     *
     * @return list<array<string, mixed>>
     */
    public static function withPosts(): array
    {
        return static::select(
            'SELECT c.*, COUNT(p.id) AS post_count FROM categories c
             JOIN posts p ON p.category_id = c.id AND p.published_at IS NOT NULL AND p.published_at <= ?
             GROUP BY c.id ORDER BY c.sort_order',
            [date('Y-m-d H:i:s')],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findBySlug(string $slug): ?array
    {
        return static::first('SELECT * FROM categories WHERE slug = ?', [$slug]);
    }
}
