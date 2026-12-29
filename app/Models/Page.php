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
