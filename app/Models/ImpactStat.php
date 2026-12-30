<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Crud;
use Core\Model;

/**
 * Verified impact figures only. An empty result hides the section.
 */
final class ImpactStat extends Model
{
    use Crud;

    public const TABLE = 'impact_stats';

    public const SEARCH = 'label';

    /**
     * @return list<array<string, mixed>>
     */
    public static function published(): array
    {
        return static::select('SELECT * FROM impact_stats WHERE is_published = 1 ORDER BY sort_order, id');
    }
}
