<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

return [
    'up' => [
        // One album per outreach.
        "CREATE TABLE albums (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            event_id INT UNSIGNED NULL,
            title VARCHAR(190) NOT NULL,
            slug VARCHAR(190) NOT NULL UNIQUE,
            description TEXT NULL,
            happened_on DATE NULL,
            cover_id INT UNSIGNED NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            seo_title VARCHAR(70) NULL,
            seo_description VARCHAR(170) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT albums_event_fk FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE SET NULL,
            CONSTRAINT albums_cover_fk FOREIGN KEY (cover_id) REFERENCES media (id) ON DELETE SET NULL
        ) {$options}",

        "CREATE TABLE album_photos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            album_id INT UNSIGNED NOT NULL,
            media_id INT UNSIGNED NOT NULL,
            caption VARCHAR(255) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            UNIQUE KEY album_photos_unique (album_id, media_id),
            CONSTRAINT album_photos_album_fk FOREIGN KEY (album_id) REFERENCES albums (id) ON DELETE CASCADE,
            CONSTRAINT album_photos_media_fk FOREIGN KEY (media_id) REFERENCES media (id) ON DELETE CASCADE
        ) {$options}",

        // YouTube links. Each video loads only when the visitor clicks it.
        "CREATE TABLE videos (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            album_id INT UNSIGNED NULL,
            title VARCHAR(190) NOT NULL,
            video_url VARCHAR(255) NOT NULL,
            thumbnail_id INT UNSIGNED NULL,
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT videos_album_fk FOREIGN KEY (album_id) REFERENCES albums (id) ON DELETE SET NULL,
            CONSTRAINT videos_thumbnail_fk FOREIGN KEY (thumbnail_id) REFERENCES media (id) ON DELETE SET NULL
        ) {$options}",

        // The Recent work timeline. date_precision says how much of happened_on is known.
        "CREATE TABLE milestones (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            program_id INT UNSIGNED NULL,
            album_id INT UNSIGNED NULL,
            title VARCHAR(190) NOT NULL,
            description TEXT NULL,
            happened_on DATE NOT NULL,
            date_precision ENUM('day', 'month', 'year') NOT NULL DEFAULT 'day',
            location VARCHAR(190) NULL,
            image_id INT UNSIGNED NULL,
            is_featured TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT milestones_program_fk FOREIGN KEY (program_id) REFERENCES programs (id) ON DELETE SET NULL,
            CONSTRAINT milestones_album_fk FOREIGN KEY (album_id) REFERENCES albums (id) ON DELETE SET NULL,
            CONSTRAINT milestones_image_fk FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL
        ) {$options}",
    ],
    'down' => [
        'DROP TABLE IF EXISTS milestones',
        'DROP TABLE IF EXISTS videos',
        'DROP TABLE IF EXISTS album_photos',
        'DROP TABLE IF EXISTS albums',
    ],
];
