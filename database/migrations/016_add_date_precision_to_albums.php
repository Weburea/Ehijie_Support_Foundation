<?php

declare(strict_types=1);

// How much of an album's date is known, as on the timeline. Albums so far showed
// the month, so that stays the default.
return [
    'up' => [
        "ALTER TABLE albums ADD date_precision ENUM('day', 'month', 'year') NOT NULL DEFAULT 'month' AFTER happened_on",
    ],
    'down' => [
        'ALTER TABLE albums DROP COLUMN date_precision',
    ],
];
