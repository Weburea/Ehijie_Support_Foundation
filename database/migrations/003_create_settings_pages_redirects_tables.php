<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

return [
    'up' => [
        // is_placeholder = 1 marks a dummy value that must be replaced before launch.
        "CREATE TABLE settings (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `key` VARCHAR(100) NOT NULL UNIQUE,
            value TEXT NULL,
            label VARCHAR(150) NOT NULL DEFAULT '',
            group_name VARCHAR(50) NOT NULL DEFAULT 'general',
            is_placeholder TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
        ) {$options}",

        // Fixed fields for pages such as Home, About and Privacy, stored as JSON.
        "CREATE TABLE pages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `key` VARCHAR(60) NOT NULL UNIQUE,
            title VARCHAR(190) NOT NULL,
            fields JSON NOT NULL,
            needs_review TINYINT(1) NOT NULL DEFAULT 0,
            seo_title VARCHAR(70) NULL,
            seo_description VARCHAR(170) NULL,
            seo_image_id INT UNSIGNED NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT pages_seo_image_fk FOREIGN KEY (seo_image_id) REFERENCES media (id) ON DELETE SET NULL,
            CONSTRAINT pages_updated_by_fk FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
        ) {$options}",

        "CREATE TABLE redirects (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            from_path VARCHAR(255) NOT NULL UNIQUE,
            to_path VARCHAR(255) NOT NULL,
            status_code SMALLINT UNSIGNED NOT NULL DEFAULT 301,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) {$options}",
    ],
    'down' => [
        'DROP TABLE IF EXISTS redirects',
        'DROP TABLE IF EXISTS pages',
        'DROP TABLE IF EXISTS settings',
    ],
];
