-- =====================================================================
-- Saha+ – User module : database script
-- Import in phpMyAdmin (Import tab) or run: php app/feature-User/database/install.php
-- Creates the shared database `saha_plus` if needed, then (re)creates the
-- tables of the User module. Re-importing RESETS these tables (and the SafeSpace sessions).
-- =====================================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS saha_plus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saha_plus;

-- SafeSpace sessions (Record module) belong to the accounts: they are reset with them.
-- install.php re-creates that table right away; with phpMyAdmin, import feature-Record/database/record.sql after this file.
DROP TABLE IF EXISTS recording;
DROP TABLE IF EXISTS activity_log;
DROP TABLE IF EXISTS login_attempt;
DROP TABLE IF EXISTS user_token;
DROP TABLE IF EXISTS user;

-- ---------------------------------------------------------------------
-- user : every account of the platform (patients, therapists, admins)
-- ---------------------------------------------------------------------
CREATE TABLE user (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name         VARCHAR(50)  NOT NULL,
    last_name          VARCHAR(50)  NOT NULL,
    email              VARCHAR(190) NOT NULL,
    phone              VARCHAR(20)  NULL,                 -- E.164 format, e.g. +21620123456
    password_hash      VARCHAR(255) NOT NULL,             -- password_hash() – never the plain password
    role               ENUM('patient', 'therapist', 'admin') NOT NULL DEFAULT 'patient',
    status             ENUM('pending', 'active', 'blocked') NOT NULL DEFAULT 'pending',
    blood_type         ENUM('O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+') NULL,
    birth_date         DATE NULL,
    email_verified_at  DATETIME NULL,
    phone_verified_at  DATETIME NULL,
    face_descriptor    TEXT NULL,                         -- JSON array of 128 numbers (face-api.js)
    face_enrolled_at   DATETIME NULL,
    last_login_at      DATETIME NULL,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_email (email),
    UNIQUE KEY uq_user_phone (phone),
    KEY idx_user_role (role),
    KEY idx_user_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- user_token : one-time codes (email verification, password reset,
-- phone verification). Only a HASH of the code is stored.
-- ---------------------------------------------------------------------
CREATE TABLE user_token (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NOT NULL,
    type        ENUM('email_verify', 'password_reset', 'phone_verify') NOT NULL,
    channel     ENUM('email', 'sms') NOT NULL DEFAULT 'email',
    code_hash   CHAR(64) NOT NULL,                       -- sha256 of the code
    expires_at  DATETIME NOT NULL,
    attempts    TINYINT UNSIGNED NOT NULL DEFAULT 0,     -- wrong guesses, max 5
    used_at     DATETIME NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_token_user_type (user_id, type),
    CONSTRAINT fk_token_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- login_attempt : used to block brute-force attacks (rate limiting)
-- ---------------------------------------------------------------------
CREATE TABLE login_attempt (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email       VARCHAR(190) NOT NULL,
    ip_address  VARCHAR(45)  NOT NULL,
    success     TINYINT(1)   NOT NULL DEFAULT 0,
    method      ENUM('password', 'face') NOT NULL DEFAULT 'password',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_attempt_email_time (email, created_at),
    KEY idx_attempt_ip_time (ip_address, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- activity_log : history of important actions (audit trail)
-- ---------------------------------------------------------------------
CREATE TABLE activity_log (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NULL,                       -- who did it (NULL = visitor)
    target_id   INT UNSIGNED NULL,                       -- which user was affected
    action      VARCHAR(60)  NOT NULL,                   -- e.g. login, password_changed, user_deleted
    details     VARCHAR(255) NULL,
    ip_address  VARCHAR(45)  NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_log_user (user_id),
    KEY idx_log_time (created_at),
    CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE SET NULL,
    CONSTRAINT fk_log_target FOREIGN KEY (target_id) REFERENCES user (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Demo accounts – password for all of them: Saha+2026!
-- (hash generated with password_hash('Saha+2026!', PASSWORD_DEFAULT))
-- ---------------------------------------------------------------------
INSERT INTO user (first_name, last_name, email, phone, password_hash, role, status, blood_type, email_verified_at) VALUES
('Admin',  'Saha',      'admin@sahaplus.test',     '+21620000001', '$2y$12$p2HfmyvMpqWkRmPUCIUeOOwkfnwDucfO.HEcblPaJDcH6tmmhhx7u', 'admin',     'active', NULL, NOW()),
('Sarra',  'Mansour',   'therapist@sahaplus.test', '+21620000002', '$2y$12$p2HfmyvMpqWkRmPUCIUeOOwkfnwDucfO.HEcblPaJDcH6tmmhhx7u', 'therapist', 'active', NULL, NOW()),
('Amira',  'Ben Salah', 'patient@sahaplus.test',   '+21620000003', '$2y$12$p2HfmyvMpqWkRmPUCIUeOOwkfnwDucfO.HEcblPaJDcH6tmmhhx7u', 'patient',   'active', 'A+', NOW()),
('Youssef','Khelifi',   'blocked@sahaplus.test',   NULL,           '$2y$12$p2HfmyvMpqWkRmPUCIUeOOwkfnwDucfO.HEcblPaJDcH6tmmhhx7u', 'patient',   'blocked','O-', NOW());
