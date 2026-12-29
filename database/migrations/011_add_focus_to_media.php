<?php

declare(strict_types=1);

// Where the important part of a photo sits, so crops keep it in view.
return [
    'up' => [
        "ALTER TABLE media ADD focus ENUM('center', 'top', 'bottom', 'left', 'right') NOT NULL DEFAULT 'center' AFTER alt_text",
    ],
    'down' => [
        'ALTER TABLE media DROP COLUMN focus',
    ],
];
