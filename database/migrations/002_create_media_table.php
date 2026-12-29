<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

return [
    'up' => [
        // One row per uploaded image. "sizes" lists the resized WebP copies.
        "CREATE TABLE media (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            path VARCHAR(255) NOT NULL,
            original_name VARCHAR(255) NULL,
            mime_type VARCHAR(100) NOT NULL,
            width INT UNSIGNED NOT NULL,
            height INT UNSIGNED NOT NULL,
            size_bytes INT UNSIGNED NOT NULL DEFAULT 0,
            sizes JSON NULL,
            alt_text VARCHAR(255) NOT NULL DEFAULT '',
            uploaded_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT media_uploaded_by_fk FOREIGN KEY (uploaded_by) REFERENCES users (id) ON DELETE SET NULL
        ) {$options}",
    ],
    'down' => [
        'DROP TABLE IF EXISTS media',
    ],
];
