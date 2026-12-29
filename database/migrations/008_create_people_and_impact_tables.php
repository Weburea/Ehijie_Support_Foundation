<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

return [
    'up' => [
        // Only verified figures. The Home section stays hidden while this table is empty.
        "CREATE TABLE impact_stats (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            label VARCHAR(150) NOT NULL,
            value INT UNSIGNED NOT NULL,
            suffix VARCHAR(20) NULL,
            source_note VARCHAR(255) NOT NULL,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
        ) {$options}",

        // Trustees and staff. is_published = 0 until details are confirmed.
        "CREATE TABLE team_members (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            role VARCHAR(150) NOT NULL,
            bio TEXT NULL,
            photo_id INT UNSIGNED NULL,
            consent TINYINT(1) NOT NULL DEFAULT 0,
            is_published TINYINT(1) NOT NULL DEFAULT 0,
            note VARCHAR(255) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            CONSTRAINT team_members_photo_fk FOREIGN KEY (photo_id) REFERENCES media (id) ON DELETE SET NULL
        ) {$options}",

        // Switched off for now.
        "CREATE TABLE testimonials (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            role VARCHAR(150) NULL,
            quote TEXT NOT NULL,
            photo_id INT UNSIGNED NULL,
            consent TINYINT(1) NOT NULL DEFAULT 0,
            is_published TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            CONSTRAINT testimonials_photo_fk FOREIGN KEY (photo_id) REFERENCES media (id) ON DELETE SET NULL
        ) {$options}",

        // Switched off for now. Only confirmed partnerships may be listed.
        "CREATE TABLE partners (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            url VARCHAR(255) NULL,
            logo_id INT UNSIGNED NULL,
            consent TINYINT(1) NOT NULL DEFAULT 0,
            is_published TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            CONSTRAINT partners_logo_fk FOREIGN KEY (logo_id) REFERENCES media (id) ON DELETE SET NULL
        ) {$options}",
    ],
    'down' => [
        'DROP TABLE IF EXISTS partners',
        'DROP TABLE IF EXISTS testimonials',
        'DROP TABLE IF EXISTS team_members',
        'DROP TABLE IF EXISTS impact_stats',
    ],
];
