<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\Crud;
use Core\Model;

/**
 * Keys for apps and partners that use the API. Only a SHA-256 hash of each
 * token is stored, so a token is shown once, when it is made.
 */
final class ApiToken extends Model
{
    use Crud;

    public const TABLE = 'api_tokens';

    public const SEARCH = 'name';

    /** What a token may do. A content token can never read donors. */
    public const ABILITIES = [
        'content:read' => 'Read programs, events, news and the gallery',
        'donations:read' => 'Read donations: amount, date, cause, status and reference',
        'donors:read' => 'Read donor records, including names and contact details',
    ];

    /** Abilities whose every use is recorded in api_access_log. */
    public const LOGGED = ['donations:read', 'donors:read'];

    private const PREFIX = 'efapi_';

    /**
     * @return array<string, mixed>|null
     */
    public static function find(int $id): ?array
    {
        return static::first('SELECT * FROM api_tokens WHERE id = ?', [$id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findByHash(string $value): ?array
    {
        return static::first('SELECT * FROM api_tokens WHERE token_hash = ? LIMIT 1', [$value]);
    }

    public static function count(): int
    {
        return (int) (static::first('SELECT COUNT(*) AS n FROM api_tokens')['n'] ?? 0);
    }

    /**
     * Make a token and return it in full. This is the only time it can be read.
     *
     * @param list<string> $abilities
     * @return array{id: int, token: string}
     */
    public static function issue(string $name, array $abilities, string $expiresAt, ?int $userId): array
    {
        $token = self::PREFIX . bin2hex(random_bytes(24));
        $id = static::insert(
            'INSERT INTO api_tokens (name, token_hash, abilities, created_by, expires_at) VALUES (?, ?, ?, ?, ?)',
            [$name, hash('sha256', $token), json_encode(array_values($abilities), JSON_THROW_ON_ERROR), $userId, $expiresAt],
        );

        return ['id' => $id, 'token' => $token];
    }

    /**
     * The token row for a plain token, with "abilities" decoded, or null.
     *
     * @return array<string, mixed>|null
     */
    public static function findByPlain(string $token): ?array
    {
        if (! preg_match('/^' . self::PREFIX . '[a-f0-9]{48}$/', $token)) {
            return null;
        }

        $row = static::first('SELECT * FROM api_tokens WHERE token_hash = ? LIMIT 1', [hash('sha256', $token)]);
        if ($row !== null) {
            $row['abilities'] = json_decode((string) $row['abilities'], true) ?: [];
        }

        return $row;
    }

    /**
     * @param array<string, mixed> $token
     */
    public static function isUsable(array $token): bool
    {
        return $token['revoked_at'] === null && (strtotime((string) $token['expires_at']) ?: 0) > time();
    }

    public static function touch(int $id): void
    {
        static::execute('UPDATE api_tokens SET last_used_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }

    public static function revoke(int $id): void
    {
        static::execute('UPDATE api_tokens SET revoked_at = COALESCE(revoked_at, ?) WHERE id = ?', [date('Y-m-d H:i:s'), $id]);
    }

    /**
     * Record one use of donor or donation data.
     */
    public static function logAccess(int $tokenId, string $endpoint): void
    {
        static::execute('INSERT INTO api_access_log (api_token_id, endpoint) VALUES (?, ?)', [$tokenId, mb_substr($endpoint, 0, 255)]);
    }

    /**
     * The newest uses of donor and donation data by one token.
     *
     * @return list<array<string, mixed>>
     */
    public static function accessLog(int $tokenId, int $limit = 20): array
    {
        return static::select(
            'SELECT endpoint, created_at FROM api_access_log WHERE api_token_id = ? ORDER BY id DESC LIMIT ' . max(1, $limit),
            [$tokenId],
        );
    }
}
