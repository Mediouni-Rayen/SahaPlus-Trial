<?php
declare(strict_types=1);

/**
 * Ensures the SafeSpace schema (all 5 tables + `recording.prompt_id`) exists even if an older
 * database snapshot is running in XAMPP before `record.sql` is manually re-imported.
 */
final class Schema
{
    private static bool $ensured = false;

    public static function ensure(PDO $pdo): void
    {
        if (self::$ensured) {
            return;
        }
        self::$ensured = true;

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS reflection_prompt (
                id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
                created_by        INT UNSIGNED NULL,
                title             VARCHAR(80)  NOT NULL,
                question          VARCHAR(200) NOT NULL,
                category          ENUM('anxiety', 'stress', 'gratitude', 'weekly_check', 'sleep', 'general') NOT NULL DEFAULT 'general',
                recommended_mode  ENUM('video', 'blur', 'voice') NOT NULL DEFAULT 'video',
                suggested_seconds SMALLINT UNSIGNED NOT NULL DEFAULT 120,
                is_active         TINYINT(1)   NOT NULL DEFAULT 1,
                created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at        DATETIME     NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_prompt_active (is_active, category),
                CONSTRAINT fk_prompt_author FOREIGN KEY (created_by) REFERENCES user (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $hasPromptId = (int)$pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'recording' AND COLUMN_NAME = 'prompt_id'"
        )->fetchColumn();

        if ($hasPromptId === 0) {
            $pdo->exec('ALTER TABLE recording ADD COLUMN prompt_id INT UNSIGNED NULL AFTER therapist_id');
            $pdo->exec('ALTER TABLE recording ADD KEY idx_recording_prompt (prompt_id)');
            $pdo->exec('ALTER TABLE recording ADD CONSTRAINT fk_recording_prompt FOREIGN KEY (prompt_id) REFERENCES reflection_prompt (id) ON DELETE SET NULL');
        }

        $hasUpdatedAt = (int)$pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'recording' AND COLUMN_NAME = 'updated_at'"
        )->fetchColumn();

        if ($hasUpdatedAt === 0) {
            $pdo->exec('ALTER TABLE recording ADD COLUMN updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER reviewed_at');
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS session_followup (
                id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
                recording_id   INT UNSIGNED NOT NULL,
                author_id      INT UNSIGNED NULL,
                title          VARCHAR(100) NOT NULL,
                instructions   TEXT NULL,
                category       ENUM('breathing', 'journaling', 'sleep', 'social', 'consultation') NOT NULL DEFAULT 'breathing',
                priority       ENUM('low', 'medium', 'high') NOT NULL DEFAULT 'medium',
                due_date       DATE NOT NULL,
                status         ENUM('pending', 'in_progress', 'completed') NOT NULL DEFAULT 'pending',
                patient_note   VARCHAR(500) NULL,
                completed_at   DATETIME NULL,
                created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at     DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_followup_recording (recording_id, status),
                KEY idx_followup_due (due_date, priority),
                CONSTRAINT fk_followup_recording FOREIGN KEY (recording_id) REFERENCES recording (id) ON DELETE CASCADE,
                CONSTRAINT fk_followup_author FOREIGN KEY (author_id) REFERENCES user (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS session_checkin (
                id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
                recording_id    INT UNSIGNED NOT NULL,
                patient_id      INT UNSIGNED NOT NULL,
                mood_score      TINYINT UNSIGNED NOT NULL,
                energy_level    TINYINT UNSIGNED NOT NULL,
                triggers        VARCHAR(150) NULL,
                note            VARCHAR(500) NOT NULL,
                therapist_flag  ENUM('none', 'monitor', 'urgent') NOT NULL DEFAULT 'none',
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at      DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_checkin_recording (recording_id, created_at),
                KEY idx_checkin_patient (patient_id, created_at),
                CONSTRAINT fk_checkin_recording FOREIGN KEY (recording_id) REFERENCES recording (id) ON DELETE CASCADE,
                CONSTRAINT fk_checkin_patient FOREIGN KEY (patient_id) REFERENCES user (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS sms_notification (
                id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
                recording_id    INT UNSIGNED NULL,
                recipient_id    INT UNSIGNED NULL,
                recipient_phone VARCHAR(25) NULL,
                event_type      ENUM('attention_alert', 'session_reviewed', 'followup_assigned', 'checkin_urgent', 'trend_warning', 'followup_overdue') NOT NULL,
                message         VARCHAR(320) NOT NULL,
                channel_status  ENUM('sent_twilio', 'simulated_local', 'failed') NOT NULL DEFAULT 'simulated_local',
                provider_note   VARCHAR(255) NULL,
                is_read         TINYINT(1) NOT NULL DEFAULT 0,
                created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_sms_recording (recording_id, created_at),
                KEY idx_sms_event (event_type, created_at),
                CONSTRAINT fk_sms_recording FOREIGN KEY (recording_id) REFERENCES recording (id) ON DELETE CASCADE,
                CONSTRAINT fk_sms_recipient FOREIGN KEY (recipient_id) REFERENCES user (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $hasIsRead = (int)$pdo->query(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sms_notification' AND COLUMN_NAME = 'is_read'"
        )->fetchColumn();
        if ($hasIsRead === 0) {
            $pdo->exec('ALTER TABLE sms_notification ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER provider_note');
        }

        $eventTypeCol = (string)$pdo->query(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'sms_notification' AND COLUMN_NAME = 'event_type'"
        )->fetchColumn();
        if ($eventTypeCol !== '' && !str_contains($eventTypeCol, 'trend_warning')) {
            $pdo->exec("ALTER TABLE sms_notification MODIFY COLUMN event_type ENUM('attention_alert', 'session_reviewed', 'followup_assigned', 'checkin_urgent', 'trend_warning', 'followup_overdue') NOT NULL");
        }

        $promptCount = (int)$pdo->query('SELECT COUNT(*) FROM reflection_prompt')->fetchColumn();
        if ($promptCount === 0) {
            $pdo->exec("
                INSERT INTO reflection_prompt (title, question, category, recommended_mode, suggested_seconds, is_active) VALUES
                ('Weekly check-in', 'How was my week, and what moment stayed with me the most?', 'weekly_check', 'video', 120, 1),
                ('Something weighing on me', 'What is currently weighing on my mind that I want to share safely?', 'stress', 'blur', 150, 1),
                ('A small win today', 'What is one small win or peaceful moment I experienced today?', 'gratitude', 'video', 90, 1),
                ('Therapy preparation', 'What topics do I want to bring up in my next live session?', 'general', 'voice', 120, 1),
                ('Managing anxiety', 'What triggered tension recently, and what helped me ground myself?', 'anxiety', 'blur', 120, 1),
                ('Evening wind-down', 'How is my energy and sleep quality feeling over the last few days?', 'sleep', 'voice', 90, 1)
            ");
        }
    }
}
