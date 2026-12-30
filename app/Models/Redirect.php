<?php

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Old addresses that now live somewhere else, such as an event whose web
 * address was changed. Visitors and search engines are sent on with a 301.
 */
final class Redirect extends Model
{
    /**
     * @return array<string, mixed>|null
     */
    public static function forPath(string $path): ?array
    {
        return static::first('SELECT * FROM redirects WHERE from_path = ? LIMIT 1', [$path]);
    }

    /**
     * Send $from to $to from now on. Older redirects to $from are pointed straight at
     * $to, so there are never chains, and a redirect away from $to is removed, so
     * changing an address back never makes a loop.
     */
    public static function record(string $from, string $to): void
    {
        if ($from === $to) {
            return;
        }

        static::transaction(static function () use ($from, $to): void {
            static::execute('DELETE FROM redirects WHERE from_path = ?', [$to]);
            static::execute('UPDATE redirects SET to_path = ? WHERE to_path = ?', [$to, $from]);
            static::execute(
                'INSERT INTO redirects (from_path, to_path, status_code) VALUES (?, ?, 301)
                 ON DUPLICATE KEY UPDATE to_path = VALUES(to_path), status_code = 301',
                [$from, $to],
            );
        });
    }
}
