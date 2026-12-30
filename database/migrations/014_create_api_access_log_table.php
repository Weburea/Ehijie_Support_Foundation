<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

// Each use of donor or donation data through the API is recorded: which token, when, and what was asked for.
// The setting lists other websites allowed to call the API from a browser. Empty means none.
return [
    'up' => [
        "CREATE TABLE api_access_log (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            api_token_id INT UNSIGNED NULL,
            endpoint VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX api_access_log_token (api_token_id, created_at),
            CONSTRAINT api_access_log_token_fk FOREIGN KEY (api_token_id) REFERENCES api_tokens (id) ON DELETE SET NULL
        ) {$options}",

        "INSERT IGNORE INTO settings (`key`, value, label, group_name, is_placeholder, sort_order)
         VALUES ('api_allowed_origins', '', 'Websites allowed to use the API from a browser', 'api', 0, 100)",
    ],
    'down' => [
        "DELETE FROM settings WHERE `key` = 'api_allowed_origins'",
        'DROP TABLE IF EXISTS api_access_log',
    ],
];
