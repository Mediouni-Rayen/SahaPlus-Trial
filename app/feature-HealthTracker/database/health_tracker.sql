CREATE TABLE IF NOT EXISTS ht_health_records (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 record_type VARCHAR(40) NOT NULL, value DECIMAL(10,2) NOT NULL, unit VARCHAR(24) NOT NULL,
 recorded_at DATETIME NOT NULL, notes TEXT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_ht_records_user_date(user_id,recorded_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ht_health_goals (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 goal_type VARCHAR(80) NOT NULL, target_value DECIMAL(10,2) NOT NULL, unit VARCHAR(24) NOT NULL,
 start_date DATE NOT NULL, end_date DATE NULL, status ENUM('active','completed','paused') NOT NULL DEFAULT 'active',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_ht_goals_user(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ht_medications (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 name VARCHAR(120) NOT NULL, dosage VARCHAR(120) NOT NULL, instructions TEXT NULL,
 start_date DATE NOT NULL, end_date DATE NULL, quantity_remaining INT UNSIGNED NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_ht_medications_user(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ht_medication_schedules (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 medication_id BIGINT UNSIGNED NOT NULL, time_of_day TIME NOT NULL,
 frequency VARCHAR(40) NOT NULL DEFAULT 'Daily', days_of_week VARCHAR(80) NOT NULL DEFAULT 'Every day',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_ht_schedule_user_time(user_id,time_of_day),
 CONSTRAINT fk_ht_schedule_medication FOREIGN KEY(medication_id) REFERENCES ht_medications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ht_intake_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 medication_id BIGINT UNSIGNED NOT NULL, status ENUM('taken','skipped') NOT NULL,
 taken_at DATETIME NOT NULL, notes VARCHAR(255) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_ht_intake_user_date(user_id,taken_at),
 CONSTRAINT fk_ht_intake_medication FOREIGN KEY(medication_id) REFERENCES ht_medications(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
