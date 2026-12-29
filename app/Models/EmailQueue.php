<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Outgoing email. Messages are saved first and sent after, so a failed send is
 * retried by "php cli.php mail:send" instead of being lost.
 */
final class EmailQueue extends Model
{
    public const MAX_ATTEMPTS = 5;

    public static function add(string $toEmail, ?string $toName, string $subject, string $html, string $text): int
    {
        return static::insert(
            'INSERT INTO email_queue (to_email, to_name, subject, html_body, text_body) VALUES (?, ?, ?, ?, ?)',
            [$toEmail, $toName, $subject, $html, $text],
        );
    }

    /**
     * Messages ready to send: pending, or failed but with attempts left and due a retry.
     *
     * @param list<int>|null $ids Only these messages.
     * @return list<array<string, mixed>>
     */
    public static function due(int $limit = 20, ?array $ids = null): array
    {
        $sql = 'SELECT * FROM email_queue
                WHERE status IN (\'pending\', \'failed\') AND attempts < ? AND send_after <= ?';
        $params = [self::MAX_ATTEMPTS, date('Y-m-d H:i:s')];

        if ($ids !== null) {
            if ($ids === []) {
                return [];
            }
            $sql .= ' AND id IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')';
            $params = array_merge($params, array_map('intval', $ids));
        }

        return static::select($sql . ' ORDER BY id LIMIT ' . max(1, $limit), $params);
    }

    public static function markSent(int $id): void
    {
        static::execute(
            'UPDATE email_queue SET status = \'sent\', attempts = attempts + 1, sent_at = ?, last_error = NULL WHERE id = ?',
            [date('Y-m-d H:i:s'), $id],
        );
    }

    /**
     * Wait longer after each failure: 5, 10, 20, 40 minutes.
     */
    public static function markFailed(int $id, int $attempts, string $error): void
    {
        $delay = 5 * (2 ** max(0, $attempts)) * 60;

        static::execute(
            'UPDATE email_queue SET status = \'failed\', attempts = attempts + 1, last_error = ?, send_after = ? WHERE id = ?',
            [mb_substr($error, 0, 1000), date('Y-m-d H:i:s', time() + $delay), $id],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM email_queue WHERE id = ?', [$id]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function to(string $email): array
    {
        return static::select('SELECT * FROM email_queue WHERE to_email = ? ORDER BY id', [$email]);
    }
}
