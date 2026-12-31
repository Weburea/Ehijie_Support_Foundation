<?php

declare(strict_types=1);

use Core\Seeder;

// Contact details are dummies until the domain, email and phone exist.
// is_placeholder = 1 lists them on the admin dashboard and blocks "php cli.php launch:check".
return static function (Seeder $db): void {
    $settings = [
        // key, value, label, group, is_placeholder
        ['site_name', 'Ehijie Ebhodaghe Love Support Foundation', 'Site name', 'general', false],
        ['slogan', 'Think Big, Act Positive', 'Slogan', 'general', false],
        ['site_url', 'http://localhost:8000', 'Website address', 'general', true],
        ['contact_email', 'info@example.org', 'Public email', 'contact', true],
        ['notification_email', 'team@example.org', 'Email that receives form messages', 'contact', true],
        ['phone', '+234 000 000 0000', 'Phone', 'contact', true],
        ['whatsapp', '+234 000 000 0000', 'WhatsApp number', 'contact', true],
        ['address', '[Office address to be confirmed], Nigeria', 'Office address', 'contact', true],
        // The foundation's own channel, confirmed 31 December 2026.
        ['youtube', 'https://www.youtube.com/@EhijieEbhodagheLoveFoundation', 'YouTube', 'social', false],
        ['facebook', '', 'Facebook', 'social', true],
        ['instagram', '', 'Instagram', 'social', true],
        ['linkedin', '', 'LinkedIn', 'social', true],
        ['tiktok', '', 'TikTok', 'social', true],
        ['x', '', 'X', 'social', true],
        ['registration_number', '', 'Registration number (only once confirmed)', 'legal', true],
    ];

    foreach ($settings as $order => [$key, $value, $label, $group, $placeholder]) {
        $db->insert('settings', [
            'key' => $key,
            'value' => $value,
            'label' => $label,
            'group_name' => $group,
            'is_placeholder' => $placeholder,
            'sort_order' => $order,
        ]);
    }
};
