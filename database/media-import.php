<?php

declare(strict_types=1);

/*
 * Starting photos to load with "php cli.php media:import". The chosen originals are
 * kept in database/media/photos (the foundation approved them for the site). The
 * importer makes the resized WebP copies in public/uploads. After launch, staff
 * upload new photos through the admin. Files left out on purpose are listed in
 * docs/private/MEDIA.md.
 *
 * Each photo: [file, alt text, focus]. Focus keeps the subject in view when cropped.
 */

$receives2025 = 'A woman receives a food pack at the 2025 Christmas Outreach';
$receives2026 = 'A woman receives a food pack at the Opoji Community Christmas Outreach';
$hall2026 = 'Women seated in the hall at the Opoji Community Christmas Outreach';
$group2026 = 'Women holding food packs in front of The Widows’ Heart banner in Opoji';

return [
    'albums' => [
        'christmas-outreach-2025' => [
            'folder' => 'database/media/photos/2025-outreach',
            'cover' => '2025-banner.jpg',
            'photos' => [
                ['2025-banner.jpg', 'The 2025 Christmas Outreach banner of the Jeffwise African Youth Digital Initiative, with the theme The Widows’ Heart and Ehijie Ebhodaghe as convener', 'center'],
                ['DSC6120.jpg', 'A smiling woman receives a food pack at the 2025 Christmas Outreach', 'left'],
                ['DSC6080.jpg', 'Volunteers setting out food packs before the 2025 Christmas Outreach', 'center'],
                ['DSC6058.jpg', 'Guests seated in the front row at the 2025 Christmas Outreach', 'center'],
                ['DSC6100.jpg', $receives2025, 'left'],
                ['DSC6075.jpg', 'A speaker addresses guests at the 2025 Christmas Outreach', 'center'],
                ['DSC6118.jpg', $receives2025, 'left'],
                ['DSC6097.jpg', 'Guests in patterned dress at the 2025 Christmas Outreach', 'center'],
                ['DSC6101.jpg', $receives2025, 'center'],
                ['DSC6089.jpg', 'A speaker at the lectern during the 2025 Christmas Outreach', 'center'],
                ['DSC6107.jpg', $receives2025, 'center'],
                ['DSC6076.jpg', 'A speaker raises her hand while addressing the 2025 Christmas Outreach', 'center'],
                ['DSC6126.jpg', $receives2025, 'center'],
                ['DSC6135.jpg', $receives2025, 'left'],
                ['handover-extra.jpg', $receives2025, 'center'],
                ['DSC6150.jpg', 'Guests and team members together at the 2025 Christmas Outreach', 'center'],
            ],
        ],
        'opoji-christmas-outreach-2026' => [
            'folder' => 'database/media/photos',
            'cover' => '2026-group-35.jpg',
            'photos' => [
                ['2026-group/2026-group-35.jpg', 'Two women in front of The Widows’ Heart banner, which names Iki Opoji Town Hall as the venue', 'center'],
                ['2026-handover/2026-handover-05.jpg', $receives2026, 'center'],
                ['2026-hall/2026-hall-04.jpg', $hall2026, 'center'],
                ['2026-group/2026-group-01.jpg', $group2026, 'center'],
                ['2026-team/2026-team-03.jpg', 'The volunteer team in front of The Widows’ Heart banner in Opoji', 'center'],
                ['2026-hall/2026-hall-10.jpg', $hall2026, 'center'],
                ['2026-handover/2026-handover-01.jpg', $receives2026, 'center'],
                ['2026-group/2026-group-14.jpg', $group2026, 'center'],
                ['2026-handover/2026-handover-04.jpg', $receives2026, 'center'],
                ['2026-hall/2026-hall-01.jpg', $hall2026, 'center'],
                ['2026-group/2026-group-20.jpg', $group2026, 'center'],
                ['2026-handover/2026-handover-07.jpg', $receives2026, 'center'],
                ['2026-hall/2026-hall-14.jpg', $hall2026, 'center'],
                ['2026-group/2026-group-27.jpg', $group2026, 'center'],
                ['2026-handover/2026-handover-09.jpg', $receives2026, 'center'],
                ['2026-group/2026-group-33.jpg', $group2026, 'center'],
                ['2026-team/2026-team-05.jpg', 'The foundation’s volunteer team in matching T-shirts', 'center'],
            ],
        ],
        'christmas-outreach-2024' => [
            'folder' => 'database/media/photos/2024-outreach',
            'cover' => '2024-banner.jpg',
            'photos' => [
                ['2024-banner.jpg', 'A volunteer beside the 2024 Christmas Outreach banner of the Jeffwise African Youth Digital Initiative', 'top'],
                ['2024-team.jpg', 'Five team members in matching black T-shirts at the 2024 Christmas Outreach', 'center'],
                ['2024-orphanage.jpg', 'The team with children and donated food outside an orphanage during the 2024 Christmas Outreach', 'center'],
            ],
        ],
        'little-saints-orphanage-visit-2024' => [
            'folder' => 'database/media/photos/2024-little-saints',
            'cover' => 'little-saints-01.jpg',
            'photos' => [
                ['little-saints-01.jpg', 'The team with children and donated food in front of the Little Saints Orphanage Home in Lagos', 'center'],
                ['little-saints-02.jpg', 'Four team members beside the food brought to the Little Saints Orphanage Home', 'center'],
                ['little-saints-04.jpg', 'Children of the Little Saints Orphanage Home with the donated food', 'center'],
                ['little-saints-03.jpg', 'Food for the children set out in front of the Little Saints Orphanage Home sign', 'center'],
            ],
        ],
    ],

    // Program photos, by program slug. Only programs that have run get a photo.
    'programs' => [
        'widows-heart' => '2026-handover-05.jpg',
        'christmas-love-and-hope-outreach' => '2026-group-01.jpg',
    ],

    // Event photos, by event slug.
    'events' => [
        'opoji-community-christmas-outreach-2026' => '2026-hall-04.jpg',
        'christmas-outreach-2025' => 'DSC6100.jpg',
    ],

    // Page fields that point at a photo, or a list of photos, by file name.
    'pages' => [
        'home' => [
            'who_images' => ['DSC6150.jpg', '2026-handover-01.jpg'],
            'widows_heart_slides' => ['DSC6080.jpg', '2026-handover-05.jpg', 'DSC6100.jpg', '2026-handover-07.jpg'],
            'widows_heart_image' => 'DSC6080.jpg',
            'get_involved_image' => '2026-team-03.jpg',
        ],
        'about' => [
            'story_image' => 'DSC6058.jpg',
            'faith_image' => 'DSC6097.jpg',
            'team_image' => '2026-team-05.jpg',
        ],
    ],
];
