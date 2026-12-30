-- Reconstructed schema for Lightweight PHP CRM
-- Import into MySQL / MariaDB (UTF-8 / utf8mb4)

CREATE TABLE IF NOT EXISTS `kontakte` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `institute_name` VARCHAR(255) DEFAULT NULL,
    `contact_name` VARCHAR(255) NOT NULL,
    `first_name` VARCHAR(100) DEFAULT NULL,
    `last_name` VARCHAR(100) DEFAULT NULL,
    `gender` VARCHAR(50) DEFAULT NULL,
    `email` VARCHAR(255) DEFAULT NULL,
    `website` VARCHAR(255) DEFAULT NULL,
    `linkedin` VARCHAR(255) DEFAULT NULL,
    `xing` VARCHAR(255) DEFAULT NULL,
    `instagram` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(100) DEFAULT NULL,
    `language` VARCHAR(100) DEFAULT NULL,
    `contact_status` VARCHAR(50) DEFAULT 'Entdeckt',
    `lead_source` VARCHAR(100) DEFAULT NULL,
    `street_address` VARCHAR(255) DEFAULT NULL,
    `city` VARCHAR(100) DEFAULT NULL,
    `zip_code` VARCHAR(20) DEFAULT NULL,
    `country` VARCHAR(100) DEFAULT NULL,
    `notes` TEXT DEFAULT NULL,
    `nlp_status` VARCHAR(100) DEFAULT NULL,
    `nlp_coach` TINYINT(1) DEFAULT 0,
    `is_customer` TINYINT(1) DEFAULT 0,
    `is_favorite` TINYINT(1) DEFAULT 0,
    `is_blacklist` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_kontakte_email` (`email`),
    KEY `idx_kontakte_contact_name` (`contact_name`),
    KEY `idx_kontakte_status` (`contact_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `interaktionen` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kontakt_id` INT UNSIGNED NOT NULL,
    `nachricht` TEXT NOT NULL,
    `sent` TINYINT(1) NOT NULL DEFAULT 1,
    `channel` VARCHAR(50) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_interaktionen_kontakt_id` (`kontakt_id`),
    CONSTRAINT `fk_interaktionen_kontakt`
        FOREIGN KEY (`kontakt_id`) REFERENCES `kontakte` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_templates` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `body` MEDIUMTEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ai_messages` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kontakt_id` INT UNSIGNED NOT NULL,
    `role` ENUM('user', 'model') NOT NULL,
    `content` MEDIUMTEXT NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_ai_messages_kontakt_id` (`kontakt_id`),
    CONSTRAINT `fk_ai_messages_kontakt`
        FOREIGN KEY (`kontakt_id`) REFERENCES `kontakte` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `scheduled_emails` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kontakt_id` INT UNSIGNED NOT NULL,
    `email_to` VARCHAR(255) NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `body` MEDIUMTEXT NOT NULL,
    `attachments` TEXT DEFAULT NULL,
    `scheduled_at` DATETIME NOT NULL,
    `status` ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    `error_message` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_scheduled_emails_kontakt_id` (`kontakt_id`),
    KEY `idx_scheduled_emails_status_time` (`status`, `scheduled_at`),
    CONSTRAINT `fk_scheduled_emails_kontakt`
        FOREIGN KEY (`kontakt_id`) REFERENCES `kontakte` (`id`)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
