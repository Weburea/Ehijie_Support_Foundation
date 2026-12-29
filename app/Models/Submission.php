<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Contact, volunteer, partner and giving-interest entries, separated by type.
 */
final class Submission extends Model
{
    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM submissions WHERE id = ?', [$id]);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM submissions')['n'] ?? 0);
    }
}
