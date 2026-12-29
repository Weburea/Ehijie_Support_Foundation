<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Trustees and staff. Only published members with consent appear on the site.
 */
final class TeamMember extends Model
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function published(): array
    {
        return static::select(
            'SELECT * FROM team_members WHERE is_published = 1 AND consent = 1 ORDER BY sort_order, id'
        );
    }
}
