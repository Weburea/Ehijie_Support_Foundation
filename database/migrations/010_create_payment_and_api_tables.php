<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

// Built now and switched off (FEATURE_DONATIONS=false). Paystack is added in phase two.
return [
    'up' => [
        // show_publicly is off by default: a donor is listed only after ticking the box.
        "CREATE TABLE donors (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(40) NULL,
            country CHAR(2) NULL,
            show_publicly TINYINT(1) NOT NULL DEFAULT 0,
            consented_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX donors_email (email)
        ) {$options}",

        // amount is a whole number in the smallest unit, such as kobo. Never a decimal.
        "CREATE TABLE donations (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            donor_id INT UNSIGNED NOT NULL,
            program_id INT UNSIGNED NULL,
            reference VARCHAR(64) NOT NULL UNIQUE,
            amount BIGINT UNSIGNED NOT NULL,
            currency CHAR(3) NOT NULL DEFAULT 'NGN',
            frequency ENUM('once', 'monthly') NOT NULL DEFAULT 'once',
            status ENUM('pending', 'paid', 'failed', 'abandoned', 'refunded') NOT NULL DEFAULT 'pending',
            gateway VARCHAR(30) NOT NULL,
            paid_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            INDEX donations_status (status, created_at),
            CONSTRAINT donations_donor_fk FOREIGN KEY (donor_id) REFERENCES donors (id) ON DELETE RESTRICT,
            CONSTRAINT donations_program_fk FOREIGN KEY (program_id) REFERENCES programs (id) ON DELETE SET NULL
        ) {$options}",

        // Each gateway event is stored once (event_key is unique), then processed.
        "CREATE TABLE payment_events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            gateway VARCHAR(30) NOT NULL,
            event_key VARCHAR(190) NOT NULL UNIQUE,
            type VARCHAR(80) NOT NULL,
            payload JSON NOT NULL,
            processed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) {$options}",

        // Only a hash of each token is stored. abilities is a JSON list such as ["donations:read"].
        "CREATE TABLE api_tokens (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            token_hash CHAR(64) NOT NULL UNIQUE,
            abilities JSON NOT NULL,
            created_by INT UNSIGNED NULL,
            expires_at DATETIME NOT NULL,
            last_used_at DATETIME NULL,
            revoked_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT api_tokens_created_by_fk FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
        ) {$options}",
    ],
    'down' => [
        'DROP TABLE IF EXISTS api_tokens',
        'DROP TABLE IF EXISTS payment_events',
        'DROP TABLE IF EXISTS donations',
        'DROP TABLE IF EXISTS donors',
    ],
];
