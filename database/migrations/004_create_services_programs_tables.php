<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

return [
    'up' => [
        // The two pillars.
        "CREATE TABLE services (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(190) NOT NULL,
            slug VARCHAR(190) NOT NULL UNIQUE,
            summary TEXT NOT NULL,
            body MEDIUMTEXT NULL,
            who_we_help TEXT NULL,
            icon VARCHAR(60) NULL,
            image_id INT UNSIGNED NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            seo_title VARCHAR(70) NULL,
            seo_description VARCHAR(170) NULL,
            seo_image_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT services_image_fk FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL,
            CONSTRAINT services_seo_image_fk FOREIGN KEY (seo_image_id) REFERENCES media (id) ON DELETE SET NULL
        ) {$options}",

        // status: active, yearly, planned or to_confirm. Planned work is never shown as done.
        "CREATE TABLE programs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            service_id INT UNSIGNED NOT NULL,
            title VARCHAR(190) NOT NULL,
            slug VARCHAR(190) NOT NULL UNIQUE,
            tagline VARCHAR(255) NULL,
            summary TEXT NOT NULL,
            body MEDIUMTEXT NULL,
            location VARCHAR(190) NULL,
            status ENUM('active', 'yearly', 'planned', 'to_confirm') NOT NULL DEFAULT 'planned',
            started_at DATE NULL,
            ended_at DATE NULL,
            image_id INT UNSIGNED NULL,
            is_featured TINYINT(1) NOT NULL DEFAULT 0,
            is_published TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            seo_title VARCHAR(70) NULL,
            seo_description VARCHAR(170) NULL,
            seo_image_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX programs_service (service_id, sort_order),
            CONSTRAINT programs_service_fk FOREIGN KEY (service_id) REFERENCES services (id) ON DELETE RESTRICT,
            CONSTRAINT programs_image_fk FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL,
            CONSTRAINT programs_seo_image_fk FOREIGN KEY (seo_image_id) REFERENCES media (id) ON DELETE SET NULL
        ) {$options}",
    ],
    'down' => [
        'DROP TABLE IF EXISTS programs',
        'DROP TABLE IF EXISTS services',
    ],
];
