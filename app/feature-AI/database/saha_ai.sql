-- =====================================================================
-- Saha+ - AI Health Assistant module : database script
-- Import this file in phpMyAdmin (or: mysql -u root < saha_ai.sql).
-- It creates the database `saha_plus` if needed (the same database as the
-- Medical Map module), then (re)creates the tables of THIS module only.
-- All tables start with `ai_` so they never collide with other modules.
-- Re-importing RESETS the ai_* tables (knowledge base, rules, logs, settings).
--
-- The conversations below are FICTIONAL SAMPLE DATA for the admin demo.
-- =====================================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS saha_plus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saha_plus;

-- RAG chunks reference ai_knowledge_entry: drop them first (table created by rag_migration.sql).
DROP TABLE IF EXISTS ai_knowledge_chunk;
DROP TABLE IF EXISTS ai_message;
DROP TABLE IF EXISTS ai_conversation;
DROP TABLE IF EXISTS ai_knowledge_entry_source;
DROP TABLE IF EXISTS ai_knowledge_entry;
DROP TABLE IF EXISTS ai_triage_keyword;
DROP TABLE IF EXISTS ai_triage_tier;
DROP TABLE IF EXISTS ai_source;
DROP TABLE IF EXISTS ai_setting;

-- ---------------------------------------------------------------------
-- Triage tiers (informational / consult / urgent) and their keywords
--   ai_triage_tier (1) ---- (0..*) ai_triage_keyword
-- ---------------------------------------------------------------------
CREATE TABLE ai_triage_tier (
    code       VARCHAR(20)  NOT NULL,
    label      VARCHAR(40)  NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ai_triage_keyword (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tier_code VARCHAR(20)  NOT NULL,
    keyword   VARCHAR(50)  NOT NULL,                 -- stored in lower case
    PRIMARY KEY (id),
    UNIQUE KEY uq_keyword_per_tier (tier_code, keyword),
    CONSTRAINT fk_keyword_tier FOREIGN KEY (tier_code) REFERENCES ai_triage_tier (code)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Trusted sources and knowledge base
--   ai_knowledge_entry (*) ---- (*) ai_source   (through ai_knowledge_entry_source)
-- ---------------------------------------------------------------------
CREATE TABLE ai_source (
    id    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    label VARCHAR(80)  NOT NULL,
    url   VARCHAR(200) NOT NULL DEFAULT '#',
    PRIMARY KEY (id),
    UNIQUE KEY uq_source_label (label)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ai_knowledge_entry (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    topic      VARCHAR(120) NOT NULL,
    summary    TEXT         NOT NULL,
    tier       VARCHAR(20)  NOT NULL DEFAULT 'informational',
    terms      VARCHAR(255) NOT NULL,                -- words that trigger this entry, comma separated, lower case
    updated_at DATE         NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_entry_topic (topic),
    CONSTRAINT fk_entry_tier FOREIGN KEY (tier) REFERENCES ai_triage_tier (code)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ai_knowledge_entry_source (
    entry_id  INT UNSIGNED NOT NULL,
    source_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (entry_id, source_id),
    CONSTRAINT fk_es_entry  FOREIGN KEY (entry_id)  REFERENCES ai_knowledge_entry (id) ON UPDATE CASCADE ON DELETE CASCADE,
    -- RESTRICT: a source still used by an entry cannot be deleted by mistake.
    CONSTRAINT fk_es_source FOREIGN KEY (source_id) REFERENCES ai_source (id)          ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Logs: ai_conversation (1) ---- (1..*) ai_message
-- ---------------------------------------------------------------------
CREATE TABLE ai_conversation (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED NULL,
    user_name  VARCHAR(60)  NOT NULL DEFAULT 'Anonymous',
    tier       VARCHAR(20)  NOT NULL,
    status     ENUM('Open', 'Completed', 'Escalated') NOT NULL DEFAULT 'Open',
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_conversation_tier (tier),
    KEY idx_conversation_user_created (user_id, created_at, id),
    CONSTRAINT fk_conversation_user FOREIGN KEY (user_id) REFERENCES user (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_conversation_tier FOREIGN KEY (tier) REFERENCES ai_triage_tier (code)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ai_message (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id INT UNSIGNED NOT NULL,
    role            ENUM('user', 'assistant') NOT NULL,
    body            TEXT     NOT NULL,
    sent_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_message_conversation (conversation_id),
    -- Deleting a conversation deletes its messages.
    CONSTRAINT fk_message_conversation FOREIGN KEY (conversation_id) REFERENCES ai_conversation (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Settings: exactly ONE row (id = 1)
-- ---------------------------------------------------------------------
CREATE TABLE ai_setting (
    id               TINYINT UNSIGNED NOT NULL DEFAULT 1,
    assistant_name   VARCHAR(80)  NOT NULL,
    emergency_number VARCHAR(8)   NOT NULL,
    welcome_message  VARCHAR(255) NOT NULL,
    disclaimer_text  VARCHAR(200) NOT NULL,
    language         ENUM('en', 'fr', 'ar') NOT NULL DEFAULT 'en',
    widget_enabled   TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    CONSTRAINT chk_setting_single_row CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- Data
-- =====================================================================

INSERT INTO ai_triage_tier (code, label, sort_order) VALUES
('informational', 'Informational', 1),
('consult', 'Consult a professional', 2),
('urgent', 'Urgent', 3);

INSERT INTO ai_triage_keyword (tier_code, keyword) VALUES
('informational', 'prevention'),
('informational', 'healthy habits'),
('informational', 'what is'),
('informational', 'how can'),
('consult', 'persistent'),
('consult', 'fever for days'),
('consult', 'blood in'),
('consult', 'dizziness'),
('urgent', 'chest pain'),
('urgent', 'can''t breathe'),
('urgent', 'cannot breathe'),
('urgent', 'stroke'),
('urgent', 'severe bleeding'),
('urgent', 'unconscious'),
('urgent', 'suicidal');

INSERT INTO ai_source (id, label, url) VALUES
(1, 'World Health Organization', 'https://www.who.int/'),
(2, 'Tunisian Ministry of Health', 'https://www.santetunisie.rns.tn/'),
(3, 'Mayo Clinic', 'https://www.mayoclinic.org/');

INSERT INTO ai_knowledge_entry (id, topic, summary, tier, terms, updated_at) VALUES
(1, 'Hypertension basics', 'High blood pressure may not cause noticeable symptoms. Regular checks and a conversation with a health professional can help you understand your readings.', 'informational', 'blood pressure,hypertension', '2026-10-20'),
(2, 'Diabetes prevention', 'Regular movement, balanced meals and preventive health visits are common parts of diabetes prevention guidance. A professional can help make advice personal to you.', 'informational', 'diabetes prevention,prevent diabetes', '2026-10-18'),
(3, 'Sleep habits', 'A steady sleep and wake time, a calm wind-down routine and a comfortable sleep space can support healthy rest. Persistent sleep difficulties are worth discussing with a professional.', 'informational', 'sleep,insomnia,rest', '2026-10-16'),
(4, 'Hydration', 'Hydration needs vary with activity, weather and individual health. Drinking water regularly and noticing thirst can be useful everyday habits.', 'informational', 'hydration,drink water,water intake,dehydration', '2026-10-14'),
(5, 'Nutrition basics', 'A varied diet that includes vegetables, fruit, pulses and whole grains can support general wellbeing. Local, accessible foods can be part of a balanced pattern.', 'informational', 'nutrition,balanced diet,healthy eating,healthy food', '2026-10-12'),
(6, 'Physical activity', 'Regular movement can support overall health. Choose an activity and pace that feel manageable, and ask a professional for tailored guidance if you have concerns.', 'informational', 'physical activity,exercise,being active,movement', '2026-10-10'),
(7, 'Stress and wellbeing', 'Taking brief pauses, talking with someone you trust and keeping supportive daily routines may help with everyday stress. If distress persists or feels overwhelming, reach out to a qualified professional.', 'informational', 'stress,relaxation,anxious', '2026-10-08'),
(8, 'Blood donation basics', 'Blood donation eligibility depends on local guidance and individual health. Contact an official donation center to learn the current requirements before donating.', 'informational', 'blood donation,donate blood,donor', '2026-10-06'),
(9, 'Hand hygiene', 'Clean your hands with soap and water, especially before eating and after using the toilet. If soap and water are unavailable, follow local public health advice for hand sanitizer.', 'informational', 'hand hygiene,wash my hands,washing hands,handwashing', '2026-10-04'),
(10, 'Vaccination in general', 'Vaccines help protect people from certain infections. Recommended vaccines and timing vary, so check the current Tunisian schedule with a health professional or public health service.', 'informational', 'vaccination,vaccines,vaccine', '2026-10-02'),
(11, 'Persistent symptoms', 'A fever that persists for several days, blood in bodily fluids or ongoing dizziness should be assessed by a qualified health professional. Please contact a clinician for personal advice.', 'consult', 'persistent,fever for days,blood in,dizziness', '2026-09-30'),
(12, 'Chest pain', 'New or severe chest pain may need immediate emergency assessment.', 'urgent', 'chest pain', '2026-09-28');

INSERT INTO ai_knowledge_entry_source (entry_id, source_id) VALUES
(1, 1),
(1, 2),
(2, 1),
(2, 2),
(3, 1),
(3, 3),
(4, 1),
(5, 1),
(5, 2),
(6, 1),
(7, 1),
(7, 3),
(8, 2),
(9, 1),
(10, 1),
(10, 2),
(11, 2),
(11, 3),
(12, 1);

-- Sample conversations: the first one is today, the next ones are one more day older each.
INSERT INTO ai_conversation (id, user_name, tier, status, created_at) VALUES
(1, 'Amira B.', 'informational', 'Completed', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 0 DAY), '09:15:00')),
(2, 'Youssef K.', 'consult', 'Escalated', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:15:00')),
(3, 'Anonymous', 'urgent', 'Escalated', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:15:00')),
(4, 'Sarra M.', 'informational', 'Completed', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:15:00')),
(5, 'Hedi R.', 'consult', 'Escalated', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '09:15:00')),
(6, 'Anonymous', 'urgent', 'Escalated', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '09:15:00')),
(7, 'Nour A.', 'informational', 'Completed', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '09:15:00')),
(8, 'Meriem S.', 'consult', 'Open', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '09:15:00'));

INSERT INTO ai_message (conversation_id, role, body, sent_at) VALUES
(1, 'user', 'How can I prevent diabetes?', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 0 DAY), '09:15:00')),
(1, 'assistant', 'General prevention includes regular movement, balanced meals and routine health checks.', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 0 DAY), '09:15:00')),
(2, 'user', 'I have had dizziness for days', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:15:00')),
(2, 'assistant', 'Persistent dizziness should be discussed with a qualified health professional.', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:15:00')),
(3, 'user', 'I have chest pain', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:15:00')),
(3, 'assistant', 'Call 190 (SAMU) now for emergency help.', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '09:15:00')),
(4, 'user', 'What is a healthy sleep routine?', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:15:00')),
(4, 'assistant', 'Consistent sleep and wake times can support healthy sleep habits.', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:15:00')),
(5, 'user', 'There is blood in my urine', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '09:15:00')),
(5, 'assistant', 'Please contact a qualified health professional promptly for assessment.', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '09:15:00')),
(6, 'user', 'I can''t breathe', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '09:15:00')),
(6, 'assistant', 'Call 190 (SAMU) now for emergency help.', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '09:15:00')),
(7, 'user', 'How often should I be active?', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '09:15:00')),
(7, 'assistant', 'Regular movement suited to your ability can support general wellbeing.', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '09:15:00')),
(8, 'user', 'Fever for days', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '09:15:00')),
(8, 'assistant', 'A fever lasting several days should be assessed by a qualified professional.', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '09:15:00'));

INSERT INTO ai_setting (id, assistant_name, emergency_number, welcome_message, disclaimer_text, language, widget_enabled) VALUES
(1, 'Saha+ Health Assistant', '190', 'Hello, I’m Saha+. Ask me for general health information or prevention tips.', 'Saha+ is educational. It does not diagnose or prescribe.', 'en', 1);
