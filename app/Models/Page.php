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
     * The page's fields, or [] when the page does not exist.
     *
     * @return array<string, mixed>
     */
    public static function fields(string $key): array
    {
        return static::findByKey($key)['fields'] ?? [];
    }
}
