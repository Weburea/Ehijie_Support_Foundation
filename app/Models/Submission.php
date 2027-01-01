<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Crud;
use Core\Model;

/**
 * Contact, volunteer, partner and giving-interest entries, separated by type.
 * The form-specific answers are stored as JSON in "payload".
 */
final class Submission extends Model
{
    use Crud;

    public const TABLE = 'submissions';

    public const SEARCH = 'name';

    public const TYPES = ['contact', 'volunteer', 'partner', 'give'];

    /**
     * @param array<string, mixed> $payload
     */
    public static function create(string $type, string $name, ?string $email, ?string $phone, array $payload): int
    {
        return static::insert(
            'INSERT INTO submissions (type, name, email, phone, payload, consented_at) VALUES (?, ?, ?, ?, ?, ?)',
            [
                $type,
                $name,
                $email,
                $phone,
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                date('Y-m-d H:i:s'),
            ],
        );
    }

    /**
     * The same entry sent again within a few minutes, if there is one.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>|null
     */
    public static function recentDuplicate(string $type, ?string $email, array $payload, int $minutes = 30): ?array
    {
        return static::first(
            'SELECT * FROM submissions WHERE type = ? AND email <=> ? AND payload = ? AND created_at >= ? LIMIT 1',
            [
                $type,
                $email,
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                date('Y-m-d H:i:s', time() - $minutes * 60),
            ],
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM submissions WHERE id = ?', [$id]);
    }

    public static function count(?string $type = null): int
    {
        $row = $type === null
            ? static::first('SELECT COUNT(*) AS n FROM submissions')
            : static::first('SELECT COUNT(*) AS n FROM submissions WHERE type = ?', [$type]);

        return (int) ($row['n'] ?? 0);
    }

    public const STATUSES = [
        'new' => 'New',
        'read' => 'Read',
        'replied' => 'Replied',
        'in_progress' => 'In progress',
        'done' => 'Done',
        'spam' => 'Spam',
    ];

    /** The colour of each status, in lists and on the status buttons. */
    public const TONES = ['new' => 'red', 'read' => 'grey', 'replied' => 'blue', 'in_progress' => 'amber', 'done' => 'green', 'spam' => 'grey'];

    public static function updateStatus(int $id, string $status, ?string $notes): void
    {
        static::execute('UPDATE submissions SET status = ?, notes = ? WHERE id = ?', [$status, $notes, $id]);
    }

    /**
     * After the team replies from the inbox. An entry already moved on (in progress,
     * done) keeps its status.
     */
    public static function markReplied(int $id): void
    {
        static::execute('UPDATE submissions SET status = \'replied\' WHERE id = ? AND status IN (\'new\', \'read\')', [$id]);
    }

    public static function markRead(int $id): void
    {
        static::execute('UPDATE submissions SET status = \'read\' WHERE id = ? AND status = \'new\'', [$id]);
    }

    /**
     * Every entry of a type, oldest first, for a spreadsheet export.
     *
     * @return list<array<string, mixed>>
     */
    public static function forExport(?string $type): array
    {
        return $type === null
            ? static::select('SELECT * FROM submissions WHERE status <> \'spam\' ORDER BY created_at, id')
            : static::select('SELECT * FROM submissions WHERE type = ? AND status <> \'spam\' ORDER BY created_at, id', [$type]);
    }

    public static function countAllNew(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM submissions WHERE status = \'new\'')['n'] ?? 0);
    }

    public static function countNew(string $type): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM submissions WHERE type = ? AND status = \'new\'', [$type])['n'] ?? 0);
    }

    /**
     * The newest entries of every type.
     *
     * @return list<array<string, mixed>>
     */
    public static function latest(int $limit = 6): array
    {
        return static::select('SELECT * FROM submissions WHERE status <> \'spam\' ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit));
    }
}
