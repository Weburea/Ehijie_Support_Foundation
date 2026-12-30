<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Pages with fixed fields, such as Home, About and Privacy.
 */
final class Page extends Model
{
    /**
     * @return array<string, mixed>|null The row, with "fields" decoded.
     */
    public static function findByKey(string $key): ?array
    {
        $page = static::first('SELECT * FROM pages WHERE `key` = ?', [$key]);
        if ($page === null) {
            return null;
        }

        $page['fields'] = json_decode((string) $page['fields'], true) ?: [];

        return $page;
    }

    /**
     * Pages whose text still has to be approved by the foundation.
     *
     * @return list<array<string, mixed>>
     */
    public static function needingReview(): array
    {
        return static::select('SELECT `key`, title FROM pages WHERE needs_review = 1 ORDER BY id');
    }

    /**
     * @return array<string, mixed>|null The row, with "fields" decoded.
     */
    public static function adminFind(int $id): ?array
    {
        $page = static::first('SELECT * FROM pages WHERE id = ?', [$id]);
        if ($page !== null) {
            $page['fields'] = json_decode((string) $page['fields'], true) ?: [];
        }

        return $page;
    }

    /**
     * Every page, in the order they were added.
     *
     * @return list<array<string, mixed>>
     */
    public static function adminList(string $query = ''): array
    {
        return $query === ''
            ? static::select('SELECT id, `key`, title, needs_review, updated_at FROM pages ORDER BY id')
            : static::select('SELECT id, `key`, title, needs_review, updated_at FROM pages WHERE title LIKE ? ORDER BY id', ['%' . addcslashes($query, '%_\\') . '%']);
    }

    /**
     * Save the page's fields, its search text and whether it still needs approval.
     *
     * @param array<string, mixed> $fields
     */
    public static function saveAdmin(int $id, array $fields, bool $needsReview, ?string $seoTitle, ?string $seoDescription, ?int $seoImageId, ?int $userId): void
    {
        static::execute(
            'UPDATE pages SET fields = ?, needs_review = ?, seo_title = ?, seo_description = ?, seo_image_id = ?, updated_by = ? WHERE id = ?',
            [
                json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                $needsReview ? 1 : 0,
                $seoTitle,
                $seoDescription,
                $seoImageId,
                $userId,
                $id,
            ],
        );
    }

    /**
     * Change one field and keep the others.
     */
    public static function setField(string $key, string $field, mixed $value): void
    {
        $fields = static::fields($key);
        $fields[$field] = $value;

        static::execute(
            'UPDATE pages SET fields = ? WHERE `key` = ?',
            [json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $key],
        );
    }

    /**
     * The page's fields, or [] when the page does not exist.
     *
     * @return array<string, mixed>
     */
    public static function fields(string $key): array
    {
        return static::findByKey($key)['fields'] ?? [];
    }
}
