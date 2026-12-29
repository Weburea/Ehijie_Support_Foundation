<?php

declare(strict_types=1);

use Core\Seeder;

// Outreaches from the plan's "Recent work timeline" and the foundation profile.
// Photos are added to the albums later, through the admin uploader.
return static function (Seeder $db): void {
    $widowsHeart = $db->id('programs', 'slug', 'widows-heart');
    $christmas = $db->id('programs', 'slug', 'christmas-love-and-hope-outreach');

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

    // The date comes from the flyer and the camera photos. Time and venue are not known.
    $outreach2025 = $db->insert('events', [
        'program_id' => $widowsHeart,
        'title' => 'Christmas Outreach 2025: The Widows’ Heart',
        'slug' => 'christmas-outreach-2025',
        'summary' => 'The 2025 Christmas Outreach, carrying the theme The Widows’ Heart.',
        'venue' => null,
        'address' => null,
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
        'sort_order' => 1,
    ]);

    $album2025 = $db->insert('albums', [
        'event_id' => $outreach2025,
        'title' => 'Christmas Outreach 2025',
        'slug' => 'christmas-outreach-2025',
        'happened_on' => '2025-12-20',
        'sort_order' => 2,
    ]);

    $album2024 = $db->insert('albums', [
        'event_id' => null,
        'title' => 'Christmas Outreach 2024',
        'slug' => 'christmas-outreach-2024',
        'happened_on' => '2024-12-01',
        'sort_order' => 3,
    ]);

    $milestones = [
        ['Opoji Community Christmas Outreach', 'The Widows’ Heart', '2026-12-18', 'day', 'Opoji', $album2026, 1],
        ['Christmas Outreach', 'The Widows’ Heart', '2025-12-20', 'day', null, $album2025, 2],
        ['Christmas Outreach', 'The Widows’ Heart', '2024-12-01', 'month', null, $album2024, 3],
    ];

    foreach ($milestones as [$title, $description, $date, $precision, $location, $album, $order]) {
        $db->insert('milestones', [
            'program_id' => $widowsHeart,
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
