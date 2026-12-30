<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Encrypts small secrets, such as two-factor keys, with a key made from APP_KEY,
 * so a copy of the database alone cannot be used to make login codes.
 * AES-256-GCM through OpenSSL, which XAMPP and shared hosts provide.
 */
final class Crypt
{
    private const CIPHER = 'aes-256-gcm';

    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $iv, $tag);

        if ($cipher === false) {
            throw new RuntimeException('Could not encrypt the value.');
        }

        return base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(string $encoded): string
    {
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) <= 28) {
            throw new RuntimeException('The encrypted value is damaged.');
        }

        $plain = openssl_decrypt(substr($raw, 28), self::CIPHER, self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));

        if ($plain === false) {
            throw new RuntimeException('The encrypted value could not be read. Has APP_KEY changed?');
        }

        return $plain;
    }

    private static function key(): string
    {
        $key = (string) config('app.key');
        if ($key === '') {
            throw new RuntimeException('APP_KEY is empty. Run: php cli.php key:generate');
        }

        return hash('sha256', 'crypt|' . $key, true);
    }
}
