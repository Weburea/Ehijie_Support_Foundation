<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

return [
    'up' => [
        "CREATE TABLE users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('owner', 'editor', 'support') NOT NULL DEFAULT 'editor',
            two_factor_secret VARCHAR(255) NULL,
            two_factor_confirmed_at DATETIME NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            last_login_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP
        ) {$options}",

        "CREATE TABLE login_attempts (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(190) NOT NULL,
            ip_address VARCHAR(45) NOT NULL,
            succeeded TINYINT(1) NOT NULL DEFAULT 0,
            attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX login_attempts_email_time (email, attempted_at),
            INDEX login_attempts_ip_time (ip_address, attempted_at)
        ) {$options}",
    ],
    'down' => [
        'DROP TABLE IF EXISTS login_attempts',
        'DROP TABLE IF EXISTS users',
    ],
];
