<?php

declare(strict_types=1);

// Google Analytics and Meta Pixel IDs. Empty means switched off. When set, each
// loads only for visitors who accept that kind of cookie.
return [
    'up' => [
        "INSERT IGNORE INTO settings (`key`, value, label, group_name, is_placeholder, sort_order) VALUES
            ('google_analytics_id', '', 'Google Analytics measurement ID', 'tracking', 0, 110),
            ('meta_pixel_id', '', 'Meta Pixel ID', 'tracking', 0, 111)",
    ],
    'down' => [
        "DELETE FROM settings WHERE `key` IN ('google_analytics_id', 'meta_pixel_id')",
    ],
];
