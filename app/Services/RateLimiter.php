<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Counts hits per key in a time window. Counts are kept in small files under
 * storage/cache/throttle, so no extra server software is needed.
 */
final class RateLimiter
{
    /**
     * Count one hit and return the count so far and when the window resets.
     *
     * @return array{count: int, reset: int}
     */
    public static function hit(string $key, int $decaySeconds): array
    {
        $dir = base_path('storage/cache/throttle');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $now = time();
        $handle = fopen($dir . '/' . sha1($key), 'c+');
        if ($handle === false) {
            return ['count' => 0, 'reset' => $now + $decaySeconds];
        }

        try {
            flock($handle, LOCK_EX);
            $record = json_decode((string) stream_get_contents($handle), true);

            if (! is_array($record) || ($record['reset'] ?? 0) <= $now) {
                $record = ['count' => 0, 'reset' => $now + $decaySeconds];
            }
            $record['count']++;

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, (string) json_encode($record));
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        return ['count' => (int) $record['count'], 'reset' => (int) $record['reset']];
    }
}
