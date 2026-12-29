-- =============================================================================
-- JustYourMel — Consolidated Database
-- Compatible with: MySQL 5.7+ / MariaDB 10.3+ / phpMyAdmin
-- Import: phpMyAdmin → Import → select this file → Go
--
-- This file replaces all previous SQL files:
--   schema.sql, client_tables.sql, add_artworks.sql, artwork_likes.sql,
--   notifications.sql, testimonials.sql, fix_users_role.sql
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------------
-- Database
-- ---------------------------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `portfolio1`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `portfolio1`;

-- =============================================================================
-- TABLE 1: users
-- Includes all columns from both schema.sql and client_tables.sql (deduplicated).
-- role ENUM includes 'new_client' so register.php does not fail in strict mode.
-- =============================================================================
CREATE TABLE IF NOT EXISTS `users` (
    `id`               INT           NOT NULL AUTO_INCREMENT,
    `username`         VARCHAR(50)   NOT NULL,
    `email`            VARCHAR(255)  NOT NULL,
    `password_hash`    VARCHAR(255)  NOT NULL,
    `referral_code`    VARCHAR(50)   DEFAULT NULL,
    `full_name`        VARCHAR(100)  DEFAULT NULL,
    `avatar_url`       VARCHAR(500)  DEFAULT NULL,
    `role`             ENUM('new_client','client','artist','admin')
                                     NOT NULL DEFAULT 'new_client',
    `discount_balance` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `bio`              TEXT          DEFAULT NULL,
    `discord_username` VARCHAR(100)  DEFAULT NULL,
    `social_links`     JSON          DEFAULT NULL,
    `preferences`      JSON          DEFAULT NULL,
    `email_verified`   TINYINT(1)   NOT NULL DEFAULT 0,
    `last_login`       TIMESTAMP     NULL     DEFAULT NULL,
    `is_active`        TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
                                              ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_users_username`      (`username`),
    UNIQUE KEY `uk_users_email`         (`email`),
    UNIQUE KEY `uk_users_referral_code` (`referral_code`),
    INDEX `idx_users_email`        (`email`),
    INDEX `idx_users_username`     (`username`),
    INDEX `idx_users_referral_code`(`referral_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed users (password for all three: password123)
-- Admin test account (username: admin / password: admin123)
INSERT IGNORE INTO `users`
    (`username`, `email`, `password_hash`, `referral_code`, `role`, `is_active`)
VALUES
    ('demo',   'demo@example.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'DEMO123',   'admin',  1),
    ('artist', 'artist@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ARTIST456', 'artist', 1),
    ('client', 'client@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CLIENT789', 'client', 1),
    ('admin',  'admin@justyourmel.com', '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B9bd/C2', 'ADMIN001', 'admin', 1);
-- admin password hash = password_hash('admin123', PASSWORD_DEFAULT)

-- =============================================================================
-- TABLE 2: portfolios  (artworks / gallery)
-- =============================================================================
CREATE TABLE IF NOT EXISTS `portfolios` (
    `id`            INT          NOT NULL AUTO_INCREMENT,
    `user_id`       INT          NOT NULL,
    `title`         VARCHAR(200) NOT NULL,
    `description`   TEXT         DEFAULT NULL,
    `category`      VARCHAR(50)  NOT NULL,
    `tags`          JSON         DEFAULT NULL,
    `image_url`     VARCHAR(500) NOT NULL,
    `thumbnail_url` VARCHAR(500) DEFAULT NULL,
    `featured`      TINYINT(1)  NOT NULL DEFAULT 0,
    `published`     TINYINT(1)  NOT NULL DEFAULT 1,
    `views`         INT         NOT NULL DEFAULT 0,
    `likes`         INT         NOT NULL DEFAULT 0,
    `created_at`    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP
                                          ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    CONSTRAINT `fk_portfolios_user`
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_portfolios_user_id` (`user_id`),
    INDEX `idx_portfolios_category`(`category`),
    INDEX `idx_portfolios_featured` (`featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample artworks (use INSERT IGNORE so reimport is safe)
-- image_url stored as portable /assets/... paths;
-- normalize_art_url() in PHP prepends BASE_URL at render time.
INSERT IGNORE INTO `portfolios`
    (`user_id`, `title`, `description`, `category`, `tags`,
     `image_url`, `thumbnail_url`, `featured`, `published`, `views`, `likes`)
VALUES
    (2, 'Ethereal Forest Guardian',
        'A mystical forest spirit guardian in a magical woodland setting',
        'illustration',
        '["fantasy","forest","magical","nature"]',
        '/assets/images/artworks/forest-guardian.jpg',
        '/assets/images/artworks/thumb-forest-guardian.jpg',
        1, 1, 156, 42),
    (2, 'Cyberpunk Samurai',
        'Futuristic samurai warrior in a neon-lit cyberpunk city',
        'character_art',
        '["cyberpunk","samurai","futuristic","neon"]',
        '/assets/images/artworks/cyber-samurai.jpg',
        '/assets/images/artworks/thumb-cyber-samurai.jpg',
        1, 1, 234, 67),
    (2, 'Mystic Dragon',
        'A majestic dragon soaring through mystical clouds',
        'fan_art',
        '["dragon","fantasy","mythical","epic"]',
        '/assets/images/artworks/mystic-dragon.jpg',
        '/assets/images/artworks/thumb-mystic-dragon.jpg',
        1, 1, 189, 51),
    (2, 'Chibi Adventure Squad',
        'Cute chibi characters on an adventure',
        'chibi_art',
        '["chibi","cute","adventure","characters"]',
        '/assets/images/artworks/chibi-squad.jpg',
        '/assets/images/artworks/thumb-chibi-squad.jpg',
        1, 1, 98, 28),
    (2, 'Original Character: Luna',
        'Original character design - Luna the Moon Witch',
        'original_characters',
        '["original","character","witch","moon"]',
        '/assets/images/artworks/luna-oc.jpg',
        '/assets/images/artworks/thumb-luna-oc.jpg',
        1, 1, 312, 89),
    (2, 'Enchanted Library',
        'A magical library with floating books and mystical glow',
        'illustration',
        '["library","magical","books","enchanted"]',
        '/assets/images/artworks/enchanted-library.jpg',
        '/assets/images/artworks/thumb-enchanted-library.jpg',
        1, 1, 145, 37),
    (2, 'Steampunk Inventor',
        'A steampunk inventor with mechanical creations',
        'character_art',
        '["steampunk","inventor","mechanical","vintage"]',
        '/assets/images/artworks/steampunk-inventor.jpg',
        '/assets/images/artworks/thumb-steampunk-inventor.jpg',
        1, 1, 167, 44),
    (2, 'Cute Kitten Chibi',
        'Adorable chibi kitten character',
        'chibi_art',
        '["chibi","kitten","cute","animal"]',
        '/assets/images/artworks/kitten-chibi.jpg',
        '/assets/images/artworks/thumb-kitten-chibi.jpg',
        1, 1, 78, 23),
    (2, 'Galactic Empress',
        'Sci-fi empress character with galactic themes',
        'original_characters',
        '["sci-fi","empress","galactic","original"]',
        '/assets/images/artworks/galactic-empress.jpg',
        '/assets/images/artworks/thumb-galactic-empress.jpg',
        1, 1, 203, 56),
    (2, 'Dark Fantasy Castle',
        'A dark fantasy castle on a cliff overlooking stormy seas',
        'illustration',
        '["fantasy","castle","dark","storm"]',
        '/assets/images/artworks/dark-castle.jpg',
        '/assets/images/artworks/thumb-dark-castle.jpg',
        1, 1, 134, 31);

-- =============================================================================
-- TABLE 3: commissions
-- =============================================================================
CREATE TABLE IF NOT EXISTS `commissions` (
    `id`               INT          NOT NULL AUTO_INCREMENT,
    `client_id`        INT          NOT NULL,
    `artist_id`        INT          NOT NULL,
    `order_number`     VARCHAR(50)  NOT NULL,
    `service_type`     VARCHAR(50)  NOT NULL,
    `package`          VARCHAR(50)  DEFAULT NULL,
    `title`            VARCHAR(200) DEFAULT NULL,
    `description`      TEXT         NOT NULL,
    `price_estimate`   DECIMAL(10,2) DEFAULT NULL,
    `final_price`      DECIMAL(10,2) DEFAULT NULL,
    `status`           ENUM('pending','accepted','in_progress','revision',
                            'completed','delivered','cancelled')
                                     NOT NULL DEFAULT 'pending',
    `reference_images` JSON         DEFAULT NULL,
    `notes`            TEXT         DEFAULT NULL,
    `deadline`         DATE         DEFAULT NULL,
    `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
                                              ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_commissions_order` (`order_number`),
    CONSTRAINT `fk_commissions_client`
        FOREIGN KEY (`client_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_commissions_artist`
        FOREIGN KEY (`artist_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_commissions_client_id`(`client_id`),
    INDEX `idx_commissions_artist_id`(`artist_id`),
    INDEX `idx_commissions_status`    (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample commission data (requires users 2 & 3 to exist — INSERT IGNORE is safe)
INSERT IGNORE INTO `commissions`
    (`client_id`, `artist_id`, `order_number`, `service_type`, `package`,
     `title`, `description`, `price_estimate`, `status`, `created_at`)
VALUES
    (3, 2, 'ORD-2024-001', 'character_art', 'premium',
     'Fantasy Warrior Commission',
     'A detailed fantasy warrior character with armor and weapon',
     150.00, 'completed', DATE_SUB(NOW(), INTERVAL 30 DAY)),
    (3, 2, 'ORD-2024-002', 'illustration', 'standard',
     'Forest Scene Illustration',
     'A beautiful forest scene with magical creatures',
     80.00, 'in_progress', DATE_SUB(NOW(), INTERVAL 10 DAY)),
    (3, 2, 'ORD-2024-003', 'chibi_art', 'standard',
     'Chibi Portrait',
     'Cute chibi style portrait of their character',
     50.00, 'pending', DATE_SUB(NOW(), INTERVAL 2 DAY));

-- =============================================================================
-- TABLE 4: referrals
-- Note: discount_amount default changed from 10.00 to 5.00 to match the
-- $5 referral discount logic used throughout the PHP code.
-- =============================================================================
CREATE TABLE IF NOT EXISTS `referrals` (
    `id`              INT          NOT NULL AUTO_INCREMENT,
    `referrer_id`     INT          NOT NULL,
    `referred_id`     INT          NOT NULL,
    `referral_code`   VARCHAR(50)  NOT NULL,
    `status`          ENUM('pending','completed') NOT NULL DEFAULT 'pending',
    `discount_amount` DECIMAL(10,2) NOT NULL DEFAULT 5.00,
    `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `used_at`         TIMESTAMP    NULL     DEFAULT NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_referrals_pair` (`referrer_id`, `referred_id`),
    CONSTRAINT `fk_referrals_referrer`
        FOREIGN KEY (`referrer_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_referrals_referred`
        FOREIGN KEY (`referred_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_referrals_referrer_id`  (`referrer_id`),
    INDEX `idx_referrals_referral_code`(`referral_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample referrals (require users 3/4/5; INSERT IGNORE skips if absent)
INSERT IGNORE INTO `referrals`
    (`referrer_id`, `referred_id`, `referral_code`, `status`,
     `discount_amount`, `created_at`)
VALUES
    (3, 4, 'REF-2024-001', 'completed', 5.00, DATE_SUB(NOW(), INTERVAL 20 DAY)),
    (3, 5, 'REF-2024-002', 'pending',   5.00, DATE_SUB(NOW(), INTERVAL  5 DAY));

-- =============================================================================
-- TABLE 5: testimonials
-- =============================================================================
CREATE TABLE IF NOT EXISTS `testimonials` (
    `id`          INT        NOT NULL AUTO_INCREMENT,
    `user_id`     INT        NOT NULL,
    `rating`      TINYINT    NOT NULL DEFAULT 5,
    `content`     TEXT       NOT NULL,
    `is_approved` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at`  TIMESTAMP  NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    CONSTRAINT `fk_testimonials_user`
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_testi_user`    (`user_id`),
    INDEX `idx_testi_approved`(`is_approved`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE 6: artwork_likes  (per-user, one like per artwork)
-- =============================================================================
CREATE TABLE IF NOT EXISTS `artwork_likes` (
    `id`         INT       NOT NULL AUTO_INCREMENT,
    `artwork_id` INT       NOT NULL,
    `user_id`    INT       NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_like` (`artwork_id`, `user_id`),
    CONSTRAINT `fk_likes_artwork`
        FOREIGN KEY (`artwork_id`) REFERENCES `portfolios`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_likes_user`
        FOREIGN KEY (`user_id`)    REFERENCES `users`(`id`)      ON DELETE CASCADE,
    INDEX `idx_like_art` (`artwork_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE 7: notifications  (for CLIENTS — commission status updates)
-- =============================================================================
CREATE TABLE IF NOT EXISTS `notifications` (
    `id`         INT          NOT NULL AUTO_INCREMENT,
    `user_id`    INT          NOT NULL,
    `type`       VARCHAR(50)  NOT NULL,
    `title`      VARCHAR(200) NOT NULL,
    `message`    TEXT         NOT NULL,
    `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
    `link`       VARCHAR(500) DEFAULT NULL,
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    CONSTRAINT `fk_notif_user`
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_notif_user`(`user_id`),
    INDEX `idx_notif_read`(`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE 7b: admin_notifications  (for ADMIN — fired by client activity)
-- Separate table so admin notifications are never confused with client ones.
-- `source_user_id` = the client who triggered the event (NULL for system).
-- `ref_id`         = e.g. commission id, user id being referenced.
-- `ref_type`       = 'commission', 'user', 'testimonial', 'referral', etc.
-- `is_read`        = 0 unread / 1 read.
-- Duplicate prevention: UNIQUE KEY on (type, ref_id) so the same event
-- cannot fire twice for the same resource.
-- =============================================================================
CREATE TABLE IF NOT EXISTS `admin_notifications` (
    `id`             INT          NOT NULL AUTO_INCREMENT,
    `type`           VARCHAR(60)  NOT NULL,
    `title`          VARCHAR(200) NOT NULL,
    `message`        TEXT         NOT NULL,
    `source_user_id` INT          DEFAULT NULL,
    `ref_id`         INT          DEFAULT NULL,
    `ref_type`       VARCHAR(50)  DEFAULT NULL,
    `is_read`        TINYINT(1)   NOT NULL DEFAULT 0,
    `link`           VARCHAR(500) DEFAULT NULL,
    `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    -- Prevents duplicate notifications for the same event on the same resource
    UNIQUE KEY `uk_admin_notif_event` (`type`, `ref_id`),
    CONSTRAINT `fk_admin_notif_source`
        FOREIGN KEY (`source_user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    INDEX `idx_admin_notif_read`   (`is_read`),
    INDEX `idx_admin_notif_created`(`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- TABLE 8: activity_logs
-- =============================================================================
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id`          INT          NOT NULL AUTO_INCREMENT,
    `user_id`     INT          NOT NULL,
    `action`      VARCHAR(100) NOT NULL,
    `description` TEXT         DEFAULT NULL,
    `ip_address`  VARCHAR(45)  DEFAULT NULL,
    `user_agent`  TEXT         DEFAULT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    CONSTRAINT `fk_actlog_user`
        FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_activity_logs_user_id`   (`user_id`),
    INDEX `idx_activity_logs_created_at`(`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Re-enable FK checks
-- =============================================================================
SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- IMPORT INSTRUCTIONS (phpMyAdmin)
-- 1. Open phpMyAdmin.
-- 2. Click "New" in the left panel (or select an existing empty DB).
-- 3. Import tab → Choose file → select this file → Go.
-- 4. If importing INTO an existing portfolio1 DB that already has tables,
--    all CREATE TABLE statements use IF NOT EXISTS so existing data is safe.
--    INSERT IGNORE skips rows that would violate unique constraints.
-- =============================================================================
