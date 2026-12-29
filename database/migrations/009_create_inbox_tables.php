<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

return [
    'up' => [
        // Contact, volunteer, partner and giving-interest entries, separated by type.
        "CREATE TABLE submissions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            type ENUM('contact', 'volunteer', 'partner', 'give') NOT NULL,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NULL,
            phone VARCHAR(40) NULL,
            payload JSON NOT NULL,
            status ENUM('new', 'read', 'in_progress', 'done', 'spam') NOT NULL DEFAULT 'new',
            notes TEXT NULL,
            consented_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX submissions_type_status (type, status, created_at)
        ) {$options}",

        // Double opt-in: confirmed_at is set when the visitor clicks the email link.
        "CREATE TABLE subscribers (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(190) NOT NULL UNIQUE,
            name VARCHAR(120) NULL,
            token CHAR(64) NOT NULL UNIQUE,
            source VARCHAR(60) NULL,
            consented_at DATETIME NOT NULL,
            confirmed_at DATETIME NULL,
            unsubscribed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) {$options}",

        // Outgoing email. A failed send is retried by "php cli.php mail:send".
        "CREATE TABLE email_queue (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            to_email VARCHAR(190) NOT NULL,
            to_name VARCHAR(120) NULL,
            subject VARCHAR(255) NOT NULL,
            html_body MEDIUMTEXT NOT NULL,
            text_body MEDIUMTEXT NULL,
            status ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            last_error TEXT NULL,
            send_after DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX email_queue_pending (status, send_after)
        ) {$options}",
    ],
    'down' => [
        'DROP TABLE IF EXISTS email_queue',
        'DROP TABLE IF EXISTS subscribers',
        'DROP TABLE IF EXISTS submissions',
    ],
];
