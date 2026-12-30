<?php

declare(strict_types=1);

// The last two-factor time step used, so the same code cannot be used twice.
return [
    'up' => [
        'ALTER TABLE users ADD two_factor_last_slice BIGINT UNSIGNED NULL AFTER two_factor_confirmed_at',
    ],
    'down' => [
        'ALTER TABLE users DROP COLUMN two_factor_last_slice',
    ],
];
