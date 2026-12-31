<?php

declare(strict_types=1);

/*
 * Brings a site that was seeded before 31 December 2026 up to date with the photos,
 * banners and the "Divine Vision and Mission" the foundation shared that day. The
 * seeds hold the same content for new installs; on a new install the tables are
 * still empty here, so nothing below changes anything.
 *
 * Each change only touches rows that still hold the old seeded value, so anything
 * edited in the admin since is left alone. Then run "php cli.php media:import" for
 * the new photos.
 */

$divine = [
    'divine_vision' => [
        'Ehijie Ebhodaghe Love Support Foundation is an organisation established by God to bring hope and the love of Christ to the poor, the hungry, the battered, the tattered and the hurt.',
        'To bring the love of God and hope for the future to those who have lost hope, restoring their hope and bringing unity into the body of Christ while advancing God’s Kingdom.',
    ],
    'divine_mission' => [
        'To demonstrate the love of Christ to the poor, the hungry and the hurting.',
        'To restore hope to those who have lost hope.',
        'To bring unity into the body of Christ.',
        'To advance God’s Kingdom through various endeavours.',
        'To eradicate poverty in Africa.',
        'To become an instrument that God uses in promoting His love and His hope from generation to generation.',
    ],
    'divine_closing' => ['Thank You, Jesus. Thank You, Lord.', 'To God be all the glory.'],
];

// The text has no quotes or backslashes, so it can sit in a SQL string as it is.
$json = static function (array $value): string {
    $text = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (str_contains($text, "'") || str_contains($text, '\\')) {
        throw new RuntimeException('Divine text must not contain quotes or backslashes.');
    }

    return $text;
};

return [
    'up' => [
        // The 2025 outreach was in Uromi (confirmed by the foundation). The venue is still unknown.
        "UPDATE events SET address = 'Uromi' WHERE slug = 'christmas-outreach-2025' AND (address IS NULL OR address = '')",
        "UPDATE events SET summary = 'The 2025 Christmas love giving outreach in Uromi, carrying the theme The Widows’ Heart.'
            WHERE slug = 'christmas-outreach-2025' AND summary = 'The 2025 Christmas Outreach, carrying the theme The Widows’ Heart.'",

        // Albums: how much of each date is known, and a line about each.
        "UPDATE albums SET date_precision = 'day' WHERE slug IN ('opoji-christmas-outreach-2026', 'christmas-outreach-2025')",
        "UPDATE albums SET description = 'The 2025 Christmas Outreach in Uromi, with the theme The Widows’ Heart.'
            WHERE slug = 'christmas-outreach-2025' AND (description IS NULL OR description = '')",
        "UPDATE albums SET description = 'The 2024 Christmas Outreach of the Jeffwise African Youth Digital Initiative, with the theme The Widows’ Heart.'
            WHERE slug = 'christmas-outreach-2024' AND (description IS NULL OR description = '')",

        // The 2024 visit to the Little Saints Orphanage Home in Lagos: an album and a timeline entry.
        "INSERT INTO albums (event_id, title, slug, description, happened_on, date_precision, sort_order)
            SELECT NULL, 'Visit to Little Saints Orphanage Home', 'little-saints-orphanage-visit-2024',
                   'The team’s visit to the Little Saints Orphanage Home in Lagos, with food for the children.', '2024-01-01', 'year', 4
            FROM programs WHERE slug = 'orphans-and-vulnerable-children'
              AND NOT EXISTS (SELECT 1 FROM albums WHERE slug = 'little-saints-orphanage-visit-2024')",
        "INSERT INTO milestones (program_id, album_id, title, description, happened_on, date_precision, location, sort_order)
            SELECT p.id, a.id, 'Visit to Little Saints Orphanage Home', 'Food for the children of the home', '2024-01-01', 'year', 'Lagos', 4
            FROM albums a JOIN programs p ON p.slug = 'orphans-and-vulnerable-children'
            WHERE a.slug = 'little-saints-orphanage-visit-2024'
              AND NOT EXISTS (SELECT 1 FROM milestones m WHERE m.album_id = a.id)",
        "UPDATE milestones SET location = 'Uromi'
            WHERE location IS NULL AND album_id = (SELECT id FROM albums WHERE slug = 'christmas-outreach-2025')",

        // The foundation's own YouTube channel, confirmed 31 December 2026.
        "UPDATE settings SET value = 'https://www.youtube.com/@EhijieEbhodagheLoveFoundation', label = 'YouTube', is_placeholder = 0
            WHERE `key` = 'youtube' AND value = 'https://www.youtube.com/@jeffwisemedia'",

        // About page: the Divine Vision and Mission, word for word.
        "UPDATE pages SET fields = JSON_INSERT(fields,
                '$.divine_vision', JSON_EXTRACT('" . $json($divine['divine_vision']) . "', '$'),
                '$.divine_mission', JSON_EXTRACT('" . $json($divine['divine_mission']) . "', '$'),
                '$.divine_closing', JSON_EXTRACT('" . $json($divine['divine_closing']) . "', '$'))
            WHERE `key` = 'about'",
    ],
    'down' => [
        "UPDATE pages SET fields = JSON_REMOVE(fields, '$.divine_vision', '$.divine_mission', '$.divine_closing') WHERE `key` = 'about'",
        "UPDATE settings SET value = 'https://www.youtube.com/@jeffwisemedia', label = 'YouTube (confirm this is the official channel)', is_placeholder = 1
            WHERE `key` = 'youtube' AND value = 'https://www.youtube.com/@EhijieEbhodagheLoveFoundation'",
        "DELETE m FROM milestones m JOIN albums a ON a.id = m.album_id WHERE a.slug = 'little-saints-orphanage-visit-2024'",
        "DELETE FROM albums WHERE slug = 'little-saints-orphanage-visit-2024'",
    ],
];
