<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

return [
    'up' => [
        "CREATE TABLE categories (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            slug VARCHAR(120) NOT NULL UNIQUE,
            sort_order INT NOT NULL DEFAULT 0
        ) {$options}",

        // A post is public once published_at is set and in the past.
        "CREATE TABLE posts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            category_id INT UNSIGNED NULL,
            author_id INT UNSIGNED NULL,
            title VARCHAR(190) NOT NULL,
            slug VARCHAR(190) NOT NULL UNIQUE,
            excerpt TEXT NULL,
            body MEDIUMTEXT NOT NULL,
            image_id INT UNSIGNED NULL,
            published_at DATETIME NULL,
            seo_title VARCHAR(70) NULL,
            seo_description VARCHAR(170) NULL,
            seo_image_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX posts_published (published_at),
            CONSTRAINT posts_category_fk FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL,
            CONSTRAINT posts_author_fk FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE SET NULL,
            CONSTRAINT posts_image_fk FOREIGN KEY (image_id) REFERENCES media (id) ON DELETE SET NULL,
            CONSTRAINT posts_seo_image_fk FOREIGN KEY (seo_image_id) REFERENCES media (id) ON DELETE SET NULL
        ) {$options}",
    ],
    'down' => [
        'DROP TABLE IF EXISTS posts',
        'DROP TABLE IF EXISTS categories',
    ],
];
