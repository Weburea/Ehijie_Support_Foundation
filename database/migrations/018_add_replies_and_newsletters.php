<?php

declare(strict_types=1);

$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

// Replies sent from the inbox, and newsletters sent to subscribers from the admin.
return [
    'up' => [
        // "Replied" is set when the team answers from the inbox.
        "ALTER TABLE submissions MODIFY status ENUM('new', 'read', 'replied', 'in_progress', 'done', 'spam') NOT NULL DEFAULT 'new'",

        // Each reply the team sent, with the email it went out as.
        "CREATE TABLE submission_replies (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            submission_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NULL,
            subject VARCHAR(255) NOT NULL,
            body TEXT NOT NULL,
            email_id BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX submission_replies_submission (submission_id, created_at),
            CONSTRAINT submission_replies_submission_fk FOREIGN KEY (submission_id) REFERENCES submissions (id) ON DELETE CASCADE,
            CONSTRAINT submission_replies_user_fk FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
        ) {$options}",

        // A newsletter: written as a draft, then sent once to every confirmed subscriber.
        "CREATE TABLE newsletters (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            subject VARCHAR(190) NOT NULL,
            body MEDIUMTEXT NOT NULL,
            button_label VARCHAR(60) NULL,
            button_url VARCHAR(255) NULL,
            status ENUM('draft', 'sent') NOT NULL DEFAULT 'draft',
            recipients INT UNSIGNED NOT NULL DEFAULT 0,
            created_by INT UNSIGNED NULL,
            sent_by INT UNSIGNED NULL,
            sent_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT newsletters_created_by_fk FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
            CONSTRAINT newsletters_sent_by_fk FOREIGN KEY (sent_by) REFERENCES users (id) ON DELETE SET NULL
        ) {$options}",

        // Where a reply to an email should go, the unsubscribe address for mail apps'
        // own button, and the newsletter an email belongs to.
        'ALTER TABLE email_queue
            ADD reply_to VARCHAR(190) NULL AFTER to_name,
            ADD list_unsubscribe VARCHAR(255) NULL AFTER reply_to,
            ADD newsletter_id INT UNSIGNED NULL AFTER list_unsubscribe,
            ADD INDEX email_queue_newsletter (newsletter_id, status)',
    ],
    'down' => [
        'ALTER TABLE email_queue DROP INDEX email_queue_newsletter, DROP COLUMN newsletter_id, DROP COLUMN list_unsubscribe, DROP COLUMN reply_to',
        'DROP TABLE IF EXISTS newsletters',
        'DROP TABLE IF EXISTS submission_replies',
        "UPDATE submissions SET status = 'read' WHERE status = 'replied'",
        "ALTER TABLE submissions MODIFY status ENUM('new', 'read', 'in_progress', 'done', 'spam') NOT NULL DEFAULT 'new'",
    ],
];
