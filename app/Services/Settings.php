<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use Core\ErrorHandler;
use PDOException;

/**
 * Site settings such as contact details and social links, read from the settings
 * table once per request. An empty value means "hide it": the icon or line does not appear.
 *
 * If the database cannot be reached, the plan's dummy values are used so pages still
 * render, and the error is logged.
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

    /** @var list<string>|null Keys still holding dummy values. */
    private static ?array $placeholders = null;

    public static function get(string $key, string $default = ''): string
    {
        if (self::$values === null) {
            try {
                self::$values = Setting::allValues() + self::DEFAULTS;
            } catch (PDOException $e) {
                ErrorHandler::log($e);
                self::$values = self::DEFAULTS;
            }
        }

        return self::$values[$key] ?? $default;
    }

    /**
     * A value that has been confirmed, or '' while it is still a dummy. For places
     * where a dummy must never appear, such as structured data for search engines.
     */
    public static function confirmed(string $key): string
    {
        if (self::$placeholders === null) {
            try {
                self::$placeholders = array_column(Setting::placeholders(), 'key');
            } catch (PDOException $e) {
                ErrorHandler::log($e);
                self::$placeholders = array_keys(self::DEFAULTS);
            }
        }

        return in_array($key, self::$placeholders, true) ? '' : self::get($key);
    }

    /**
     * Forget loaded values, after an admin save or between tests.
     */
    public static function flush(): void
    {
        self::$values = null;
        self::$placeholders = null;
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
