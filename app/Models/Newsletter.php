<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Crud;
use Core\Model;

/**
 * Newsletters written in the admin. A draft can be changed and tested; once sent
 * to the subscribers it is kept, unchanged, as a record.
 */
final class Newsletter extends Model
{
    use Crud;

    public const TABLE = 'newsletters';

    public const SEARCH = 'subject';

    public static function markSent(int $id, int $recipients, ?int $userId): void
    {
        static::execute(
            'UPDATE newsletters SET status = \'sent\', recipients = ?, sent_by = ?, sent_at = ? WHERE id = ? AND status = \'draft\'',
            [$recipients, $userId, date('Y-m-d H:i:s'), $id],
        );
    }

    public static function count(?string $status = null): int
    {
        $row = $status === null
            ? static::first('SELECT COUNT(*) AS n FROM newsletters')
            : static::first('SELECT COUNT(*) AS n FROM newsletters WHERE status = ?', [$status]);

        return (int) ($row['n'] ?? 0);
    }
}
