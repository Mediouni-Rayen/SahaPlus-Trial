-- =====================================================================
-- Saha+ – SafeSpace (Record module) : database script
-- Import in phpMyAdmin (Import tab) AFTER app/feature-User/database/user.sql
-- (recordings, prompts, follow-ups and check-ins link to `user` accounts).
-- Re-importing RESETS SafeSpace tables (files in storage/recordings/ stay).
-- =====================================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS saha_plus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saha_plus;

-- Drop child tables before parent tables
DROP TABLE IF EXISTS sms_notification;
DROP TABLE IF EXISTS session_checkin;
DROP TABLE IF EXISTS session_followup;
DROP TABLE IF EXISTS recording;
DROP TABLE IF EXISTS reflection_prompt;

-- ---------------------------------------------------------------------
-- 1. reflection_prompt : guided topics created in Back/Front Office
-- ---------------------------------------------------------------------
CREATE TABLE reflection_prompt (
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
    CONSTRAINT fk_prompt_author FOREIGN KEY (created_by) REFERENCES user (id) ON DELETE SET NULL,
    CONSTRAINT chk_prompt_seconds CHECK (suggested_seconds BETWEEN 30 AND 180)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. recording : a SafeSpace session sent by a patient to a therapist
--    JOINs: patient_id -> user, therapist_id -> user, prompt_id -> reflection_prompt
-- ---------------------------------------------------------------------
CREATE TABLE recording (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id        INT UNSIGNED NOT NULL,                 -- user who recorded the session
    therapist_id      INT UNSIGNED NULL,                     -- chosen therapist; NULL = first available therapist
    prompt_id         INT UNSIGNED NULL,                     -- optional guided prompt used
    mode              ENUM('video', 'blur', 'voice') NOT NULL,
    prompt            VARCHAR(200) NULL,
    file_name         VARCHAR(64)  NOT NULL,                 -- random name in storage/recordings/
    mime_type         VARCHAR(40)  NOT NULL,                 -- real type read from the file
    file_size         INT UNSIGNED NOT NULL,
    duration_seconds  SMALLINT UNSIGNED NOT NULL,
    expressions       TEXT NULL,                             -- JSON: average of the 7 expressions (0..1)
    face_ratio        DECIMAL(4,3) NULL,                     -- share of the detections where a face was found
    frames            SMALLINT UNSIGNED NOT NULL DEFAULT 0,  -- number of detections with a face
    timeline          TEXT NULL,                             -- JSON: dominant mood every 10 seconds
    dominant_mood     ENUM('neutral', 'happy', 'sad', 'angry', 'fearful', 'disgusted', 'surprised') NULL,
    attention         TINYINT(1)   NOT NULL DEFAULT 0,       -- 1 = at least one indicator is elevated
    status            ENUM('sent', 'reviewed') NOT NULL DEFAULT 'sent',
    therapist_note    TEXT NULL,                             -- reply read by the patient
    reviewed_at       DATETIME NULL,
    updated_at        DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_recording_file (file_name),
    KEY idx_recording_patient (patient_id, created_at),
    KEY idx_recording_review (therapist_id, status, created_at),
    KEY idx_recording_prompt (prompt_id),
    CONSTRAINT fk_recording_patient FOREIGN KEY (patient_id) REFERENCES user (id) ON DELETE CASCADE,
    CONSTRAINT fk_recording_therapist FOREIGN KEY (therapist_id) REFERENCES user (id) ON DELETE SET NULL,
    CONSTRAINT fk_recording_prompt FOREIGN KEY (prompt_id) REFERENCES reflection_prompt (id) ON DELETE SET NULL,
    CONSTRAINT chk_recording_duration CHECK (duration_seconds BETWEEN 1 AND 185),
    CONSTRAINT chk_recording_face_ratio CHECK (face_ratio IS NULL OR face_ratio BETWEEN 0 AND 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. session_followup : coping actions / care plan linked to a recording
-- ---------------------------------------------------------------------
CREATE TABLE session_followup (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. session_checkin : post-session mood check-in linked to a recording
-- ---------------------------------------------------------------------
CREATE TABLE session_checkin (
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
    CONSTRAINT fk_checkin_patient FOREIGN KEY (patient_id) REFERENCES user (id) ON DELETE CASCADE,
    CONSTRAINT chk_checkin_mood CHECK (mood_score BETWEEN 1 AND 5),
    CONSTRAINT chk_checkin_energy CHECK (energy_level BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. sms_notification : SMS alert log (Twilio or local safe fallback)
-- ---------------------------------------------------------------------
CREATE TABLE sms_notification (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Seed default guided prompts so SafeSpace is ready immediately
-- ---------------------------------------------------------------------
INSERT INTO reflection_prompt (title, question, category, recommended_mode, suggested_seconds, is_active) VALUES
('Weekly check-in', 'How was my week, and what moment stayed with me the most?', 'weekly_check', 'video', 120, 1),
('Something weighing on me', 'What is currently weighing on my mind that I want to share safely?', 'stress', 'blur', 150, 1),
('A small win today', 'What is one small win or peaceful moment I experienced today?', 'gratitude', 'video', 90, 1),
('Therapy preparation', 'What topics do I want to bring up in my next live session?', 'general', 'voice', 120, 1),
('Managing anxiety', 'What triggered tension recently, and what helped me ground myself?', 'anxiety', 'blur', 120, 1),
('Evening wind-down', 'How is my energy and sleep quality feeling over the last few days?', 'sleep', 'voice', 90, 1);
