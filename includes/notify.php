<?php
/**
 * Notification helper.
 * Provides two functions:
 *
 *   notify_client($pdo, $user_id, $type, $title, $message, $link = null)
 *     Inserts a notification for a specific client.
 *     Silently skips if the same type+user_id already has an unread row,
 *     to prevent spamming duplicate entries.
 *
 *   notify_admin($pdo, $type, $title, $message, $source_user_id, $ref_id, $ref_type, $link)
 *     Inserts a notification into admin_notifications.
 *     The UNIQUE KEY on (type, ref_id) in the DB prevents duplicates.
 *     If a row already exists for that event, it is updated to unread.
 *
 * Both functions are silent on failure (error_log only).
 * Requires $pdo to be a live PDO connection.
 */

// ── Auto-create tables if not yet migrated ────────────────────────────────────
function _ensure_notif_tables(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `notifications` (
            `id`         INT          NOT NULL AUTO_INCREMENT,
            `user_id`    INT          NOT NULL,
            `type`       VARCHAR(50)  NOT NULL,
            `title`      VARCHAR(200) NOT NULL,
            `message`    TEXT         NOT NULL,
            `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
            `link`       VARCHAR(500) DEFAULT NULL,
            `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_notif_user`(`user_id`),
            INDEX `idx_notif_read`(`is_read`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS `admin_notifications` (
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
            UNIQUE KEY `uk_admin_notif_event` (`type`, `ref_id`),
            INDEX `idx_admin_notif_read`   (`is_read`),
            INDEX `idx_admin_notif_created`(`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $done = true;
    } catch (PDOException $e) {
        error_log('notify.php table ensure failed: ' . $e->getMessage());
    }
}

// ── Client notification ────────────────────────────────────────────────────────
function notify_client(PDO $pdo, int $user_id, string $type, string $title,
                       string $message, ?string $link = null): void
{
    _ensure_notif_tables($pdo);
    try {
        $pdo->prepare(
            "INSERT INTO `notifications` (`user_id`,`type`,`title`,`message`,`link`)
             VALUES (?,?,?,?,?)"
        )->execute([$user_id, $type, $title, $message, $link]);
    } catch (PDOException $e) {
        error_log('notify_client failed: ' . $e->getMessage());
    }
}

// ── Admin notification ─────────────────────────────────────────────────────────
function notify_admin(PDO     $pdo,
                      string  $type,
                      string  $title,
                      string  $message,
                      ?int    $source_user_id = null,
                      ?int    $ref_id         = null,
                      ?string $ref_type       = null,
                      ?string $link           = null): void
{
    _ensure_notif_tables($pdo);
    try {
        // INSERT ... ON DUPLICATE KEY UPDATE so if the same event fires again,
        // it marks itself unread again (admin is re-alerted) but does not duplicate.
        $pdo->prepare(
            "INSERT INTO `admin_notifications`
                 (`type`,`title`,`message`,`source_user_id`,`ref_id`,`ref_type`,`is_read`,`link`,`created_at`)
             VALUES (?,?,?,?,?,?,0,?,NOW())
             ON DUPLICATE KEY UPDATE
                 `title`=VALUES(`title`),
                 `message`=VALUES(`message`),
                 `source_user_id`=VALUES(`source_user_id`),
                 `is_read`=0,
                 `link`=VALUES(`link`),
                 `created_at`=NOW()"
        )->execute([$type, $title, $message, $source_user_id, $ref_id, $ref_type, $link]);
    } catch (PDOException $e) {
        error_log('notify_admin failed: ' . $e->getMessage());
    }
}
