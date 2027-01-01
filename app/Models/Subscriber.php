<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Crud;
use Core\Model;

/**
 * Newsletter subscribers. Nobody receives news until they confirm by email.
 */
final class Subscriber extends Model
{
    use Crud;

    public const TABLE = 'subscribers';

    public const SEARCH = 'email';

    /**
     * @return array<string, mixed>|null
     */
    public static function findByEmail(string $email): ?array
    {
        return static::first('SELECT * FROM subscribers WHERE email = ? LIMIT 1', [mb_strtolower($email)]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByToken(string $token): ?array
    {
        if (! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return static::first('SELECT * FROM subscribers WHERE token = ? LIMIT 1', [$token]);
    }

    /**
     * Add a new, unconfirmed subscriber and return the confirmation token.
     */
    public static function create(string $email, ?string $name, string $source): string
    {
        $token = bin2hex(random_bytes(32));

        static::insert(
            'INSERT INTO subscribers (email, name, token, source, consented_at) VALUES (?, ?, ?, ?, ?)',
            [mb_strtolower($email), $name, $token, $source, date('Y-m-d H:i:s')],
        );

        return $token;
    }

    /**
     * Someone who left asks to join again: they must confirm again, with a new token.
     */
    public static function restart(int $id, ?string $name): string
    {
        $token = bin2hex(random_bytes(32));

        static::execute(
            'UPDATE subscribers SET token = ?, name = COALESCE(?, name), consented_at = ?, confirmed_at = NULL, unsubscribed_at = NULL WHERE id = ?',
            [$token, $name, date('Y-m-d H:i:s'), $id],
        );

        return $token;
    }

    public static function confirm(int $id): void
    {
        static::execute('UPDATE subscribers SET confirmed_at = COALESCE(confirmed_at, ?), unsubscribed_at = NULL WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }

    public static function unsubscribe(int $id): void
    {
        static::execute('UPDATE subscribers SET unsubscribed_at = COALESCE(unsubscribed_at, ?) WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM subscribers')['n'] ?? 0);
    }

    /** Admin list filters: state => SQL condition. */
    private const STATES = [
        'all' => '1 = 1',
        'confirmed' => 'confirmed_at IS NOT NULL AND unsubscribed_at IS NULL',
        'pending' => 'confirmed_at IS NULL AND unsubscribed_at IS NULL',
        'unsubscribed' => 'unsubscribed_at IS NOT NULL',
    ];

    /**
     * A page of subscribers in one state, optionally searched by email or name.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    public static function adminList(string $state, string $query, int $page, int $perPage = 25): array
    {
        $where = self::STATES[$state] ?? self::STATES['all'];
        $params = [];
        if ($query !== '') {
            $where .= ' AND (email LIKE ? OR name LIKE ?)';
            $like = '%' . addcslashes($query, '%_\\') . '%';
            $params = [$like, $like];
        }

        $total = (int) (static::first('SELECT COUNT(*) AS n FROM subscribers WHERE ' . $where, $params)['n'] ?? 0);
        $items = static::select(
            'SELECT * FROM subscribers WHERE ' . $where . ' ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $perPage) . ' OFFSET ' . ((max(1, $page) - 1) * max(1, $perPage)),
            $params,
        );

        return ['items' => $items, 'total' => $total];
    }

    public static function countState(string $state): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM subscribers WHERE ' . (self::STATES[$state] ?? self::STATES['all']))['n'] ?? 0);
    }

    /**
     * Everyone who confirmed and has not left, for a spreadsheet export.
     *
     * @return list<array<string, mixed>>
     */
    public static function confirmedList(): array
    {
        return static::select('SELECT email, name, source, confirmed_at FROM subscribers WHERE ' . self::STATES['confirmed'] . ' ORDER BY confirmed_at, id');
    }

    /**
     * Who a newsletter goes to: everyone who confirmed and has not left, with the
     * token for their own unsubscribe link.
     *
     * @return list<array{id: int, email: string, name: ?string, token: string}>
     */
    public static function audience(): array
    {
        return static::select('SELECT id, email, name, token FROM subscribers WHERE ' . self::STATES['confirmed'] . ' ORDER BY id');
    }

    /**
     * Where an email address stands: confirmed, pending (not confirmed yet), left, or null if never signed up.
     */
    public static function stateOf(?string $email): ?string
    {
        $row = $email !== null && $email !== '' ? self::findByEmail($email) : null;

        return match (true) {
            $row === null => null,
            $row['unsubscribed_at'] !== null => 'left',
            $row['confirmed_at'] !== null => 'confirmed',
            default => 'pending',
        };
    }

    public static function countConfirmed(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM subscribers WHERE confirmed_at IS NOT NULL AND unsubscribed_at IS NULL')['n'] ?? 0);
    }
}
