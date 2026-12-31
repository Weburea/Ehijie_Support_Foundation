<?php

declare(strict_types=1);

use Core\Seeder;

// Outreaches from the plan's "Recent work timeline", the foundation profile and the
// photos and banners the foundation shared on 31 December 2026.
return static function (Seeder $db): void {
    $widowsHeart = $db->id('programs', 'slug', 'widows-heart');
    $christmas = $db->id('programs', 'slug', 'christmas-love-and-hope-outreach');
    $orphans = $db->id('programs', 'slug', 'orphans-and-vulnerable-children');

    // Two flyers and the banner at the event say Iki Opoji Town Hall (one flyer says Eguare Opoji).
    // Shown for now; the team can change it in the admin.
    $opoji = $db->insert('events', [
        'program_id' => $christmas,
        'title' => 'Opoji Community Christmas Outreach 2026',
        'slug' => 'opoji-community-christmas-outreach-2026',
        'summary' => 'A Christmas outreach of The Widows’ Heart for widows and families in the Opoji community.',
        'venue' => 'Iki Opoji Town Hall',
        'address' => 'Opoji',
        'venue_confirmed' => true,
        'starts_at' => '2026-12-18 15:00:00',
        'time_confirmed' => true,
        'status' => 'completed',
    ]);

    // The date comes from the flyer and the camera photos; the foundation confirmed
    // the town. The exact venue and the time are not known.
    $outreach2025 = $db->insert('events', [
        'program_id' => $widowsHeart,
        'title' => 'Christmas Outreach 2025: The Widows’ Heart',
        'slug' => 'christmas-outreach-2025',
        'summary' => 'The 2025 Christmas love giving outreach in Uromi, carrying the theme The Widows’ Heart.',
        'venue' => null,
        'address' => 'Uromi',
        'venue_confirmed' => false,
        'starts_at' => '2025-12-20 00:00:00',
        'time_confirmed' => false,
        'status' => 'completed',
    ]);

    $album2026 = $db->insert('albums', [
        'event_id' => $opoji,
        'title' => 'Opoji Community Christmas Outreach 2026',
        'slug' => 'opoji-christmas-outreach-2026',
        'happened_on' => '2026-12-18',
        'date_precision' => 'day',
        'sort_order' => 1,
    ]);

    $album2025 = $db->insert('albums', [
        'event_id' => $outreach2025,
        'title' => 'Christmas Outreach 2025',
        'slug' => 'christmas-outreach-2025',
        'description' => 'The 2025 Christmas Outreach in Uromi, with the theme The Widows’ Heart.',
        'happened_on' => '2025-12-20',
        'date_precision' => 'day',
        'sort_order' => 2,
    ]);

    // From its banner. Only the month is known.
    $album2024 = $db->insert('albums', [
        'event_id' => null,
        'title' => 'Christmas Outreach 2024',
        'slug' => 'christmas-outreach-2024',
        'description' => 'The 2024 Christmas Outreach of the Jeffwise African Youth Digital Initiative, with the theme The Widows’ Heart.',
        'happened_on' => '2024-12-01',
        'date_precision' => 'month',
        'sort_order' => 3,
    ]);

    // The foundation's note says 2024, Lagos; the day and month are not known.
    $albumSaints = $db->insert('albums', [
        'event_id' => null,
        'title' => 'Visit to Little Saints Orphanage Home',
        'slug' => 'little-saints-orphanage-visit-2024',
        'description' => 'The team’s visit to the Little Saints Orphanage Home in Lagos, with food for the children.',
        'happened_on' => '2024-01-01',
        'date_precision' => 'year',
        'sort_order' => 4,
    ]);

    $milestones = [
        [$widowsHeart, 'Opoji Community Christmas Outreach', 'The Widows’ Heart', '2026-12-18', 'day', 'Opoji', $album2026, 1],
        [$widowsHeart, 'Christmas Outreach', 'The Widows’ Heart', '2025-12-20', 'day', 'Uromi', $album2025, 2],
        [$widowsHeart, 'Christmas Outreach', 'The Widows’ Heart', '2024-12-01', 'month', null, $album2024, 3],
        [$orphans, 'Visit to Little Saints Orphanage Home', 'Food for the children of the home', '2024-01-01', 'year', 'Lagos', $albumSaints, 4],
    ];

    foreach ($milestones as [$program, $title, $description, $date, $precision, $location, $album, $order]) {
        $db->insert('milestones', [
            'program_id' => $program,
            'album_id' => $album,
            'title' => $title,
            'description' => $description,
            'happened_on' => $date,
            'date_precision' => $precision,
            'location' => $location,
            'sort_order' => $order,
        ]);
    }
};
