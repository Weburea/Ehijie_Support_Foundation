<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Replies the team sent from the inbox, each with the email it went out as.
 */
final class SubmissionReply extends Model
{
    public static function create(int $submissionId, ?int $userId, string $subject, string $body, ?int $emailId): int
    {
        return static::insert(
            'INSERT INTO submission_replies (submission_id, user_id, subject, body, email_id) VALUES (?, ?, ?, ?, ?)',
            [$submissionId, $userId, $subject, $body, $emailId],
        );
    }

    /**
     * An entry's replies, oldest first, with who wrote them and whether the email went out.
     *
     * @return list<array<string, mixed>>
     */
    public static function forSubmission(int $submissionId): array
    {
        return static::select(
            'SELECT r.*, u.name AS user_name, q.status AS email_status, q.attempts AS email_attempts, q.sent_at AS email_sent_at
             FROM submission_replies r
             LEFT JOIN users u ON u.id = r.user_id
             LEFT JOIN email_queue q ON q.id = r.email_id
             WHERE r.submission_id = ? ORDER BY r.created_at, r.id',
            [$submissionId],
        );
    }
}
