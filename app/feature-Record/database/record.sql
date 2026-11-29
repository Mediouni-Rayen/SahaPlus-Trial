-- =====================================================================
-- Saha+ – SafeSpace (Record module) : database script
-- Import in phpMyAdmin (Import tab) AFTER app/feature-User/database/user.sql
-- (a recording belongs to an account of the table `user`).
-- Re-importing RESETS the sessions (the files in storage/recordings/ are not deleted).
-- =====================================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS saha_plus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saha_plus;

DROP TABLE IF EXISTS recording;

-- ---------------------------------------------------------------------
-- recording : a session sent by a patient to a therapist
-- ---------------------------------------------------------------------
CREATE TABLE recording (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_id        INT UNSIGNED NOT NULL,                 -- user who recorded the session
    therapist_id      INT UNSIGNED NULL,                     -- chosen therapist; NULL = first available therapist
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
    created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_recording_file (file_name),
    KEY idx_recording_patient (patient_id, created_at),
    KEY idx_recording_review (therapist_id, status, created_at),
    CONSTRAINT fk_recording_patient FOREIGN KEY (patient_id) REFERENCES user (id) ON DELETE CASCADE,
    CONSTRAINT fk_recording_therapist FOREIGN KEY (therapist_id) REFERENCES user (id) ON DELETE SET NULL,
    CONSTRAINT chk_recording_duration CHECK (duration_seconds BETWEEN 1 AND 185),
    CONSTRAINT chk_recording_face_ratio CHECK (face_ratio IS NULL OR face_ratio BETWEEN 0 AND 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
