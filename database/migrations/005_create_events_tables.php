<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

return [
    'up' => [
        // time_confirmed = 0 shows the date only. venue_confirmed = 0 marks a venue to check.
        "CREATE TABLE events (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            program_id INT UNSIGNED NULL,
            title VARCHAR(190) NOT NULL,
            slug VARCHAR(190) NOT NULL UNIQUE,
            summary TEXT NULL,
            body MEDIUMTEXT NULL,
            venue VARCHAR(190) NULL,
            address VARCHAR(255) NULL,
            venue_confirmed TINYINT(1) NOT NULL DEFAULT 1,
            starts_at DATETIME NOT NULL,
            ends_at DATETIME NULL,
            time_confirmed TINYINT(1) NOT NULL DEFAULT 1,
            capacity INT UNSIGNED NULL,
            registration_open TINYINT(1) NOT NULL DEFAULT 0,
            status ENUM('scheduled', 'completed', 'postponed', 'cancelled') NOT NULL DEFAULT 'scheduled',
            image_id INT UNSIGNED NULL,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            seo_title VARCHAR(70) NULL,
            seo_description VARCHAR(170) NULL,
            seo_image_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX events_starts (is_published, starts_at),
            CONSTRAINT events_program_fk FOREIGN KEY (program_id) REFERENCES programs (id) ON DELETE SET NULL,
            CONSTRAINT events_image_fk FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL,
            CONSTRAINT events_seo_image_fk FOREIGN KEY (seo_image_id) REFERENCES media (id) ON DELETE SET NULL
        ) {$options}",

        // Switched off for now (FEATURE_EVENT_REGISTRATION).
        "CREATE TABLE event_registrations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            event_id INT UNSIGNED NOT NULL,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NULL,
            phone VARCHAR(40) NULL,
            guests SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            consented_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT event_registrations_event_fk FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
        ) {$options}",
    ],
    'down' => [
        'DROP TABLE IF EXISTS event_registrations',
        'DROP TABLE IF EXISTS events',
    ],
];
