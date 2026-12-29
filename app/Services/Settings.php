<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Site settings such as contact details and social links.
 *
 * Until the settings table exists (step 3), this returns the plan's dummy values.
 * Every one of them is a placeholder to replace before launch. An empty value
 * means "hide it": the icon or line does not appear.
 */
final class Settings
{
    private const DEFAULTS = [
        'site_url' => 'http://localhost:8000',
        'contact_email' => 'info@example.org',
        'notification_email' => 'team@example.org',
        'phone' => '+234 000 000 0000',
        'whatsapp' => '+234 000 000 0000',
        'address' => '[Office address to be confirmed], Nigeria',
        'youtube' => 'https://www.youtube.com/@jeffwisemedia',
        'facebook' => '',
        'instagram' => '',
        'linkedin' => '',
        'tiktok' => '',
        'x' => '',
        'registration_number' => '',
    ];

    /** @var array<string, string>|null */
    private static ?array $values = null;

    public static function get(string $key, string $default = ''): string
    {
        self::$values ??= self::DEFAULTS;

        return self::$values[$key] ?? $default;
    }

    /**
     * Social links that have a value, in display order.
     *
     * @return array<string, string> Network name => address.
     */
    public static function socialLinks(): array
    {
        $links = [];
        foreach (['facebook', 'instagram', 'youtube', 'linkedin', 'tiktok', 'x'] as $network) {
            $url = self::get($network);
            if ($url !== '') {
                $links[$network] = $url;
            }
        }

        return $links;
    }

    /**
     * Digits only, for tel: and wa.me links.
     */
    public static function digits(string $key): string
    {
        return (string) preg_replace('/\D+/', '', self::get($key));
    }
}
