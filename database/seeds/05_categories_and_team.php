<?php

declare(strict_types=1);

use Core\Seeder;

return static function (Seeder $db): void {
    // From the profile: "News and Stories — announcements, activities and community stories."
    foreach ([['Announcements', 'announcements'], ['Activities', 'activities'], ['Community stories', 'community-stories']] as $order => [$name, $slug]) {
        $db->insert('categories', ['name' => $name, 'slug' => $slug, 'sort_order' => $order]);
    }

    // Trustees from the public notice. The Secretary stays hidden until the spelling is confirmed.
    $trustees = [
        ['Ehijie Jeffrey Ebhodaghe', 'Founder and Chairman', true, null],
        ['Ebhodaghe Lydia Ehinon', 'Trustee', true, null],
        ['Ewalifoh Jude Os ose', 'Secretary and Trustee', false, 'Spelling to be confirmed against the registration records.'],
    ];

    foreach ($trustees as $order => [$name, $role, $published, $note]) {
        $db->insert('team_members', [
            'name' => $name,
            'role' => $role,
            'is_published' => $published,
            'consent' => $published,
            'note' => $note,
            'sort_order' => $order,
        ]);
    }
};
