-- =====================================================================
-- Saha+ – Medical Map module : database script
-- Import this file in phpMyAdmin (or: mysql -u root < medical_map.sql).
-- It creates the database `saha_plus` if needed, then (re)creates the
-- tables of the module. Re-importing RESETS these tables only.
-- The Saha+ accounts (table `user`) belong to the User module: import
-- app/feature-User/database/user.sql too (or run its install.php).
--
-- The two entities of the module:
--   facility  (1) ---- (0..*) facility_specialty (0..*) ---- (1) specialty
--   A facility offers many specialties; a specialty is offered by many facilities
--   (many-to-many relationship, stored in the link table facility_specialty).
--
-- ALL FACILITIES BELOW ARE FICTIONAL DEMONSTRATION DATA (is_demo = 1).
-- They are not real establishments. Phone numbers are left empty.
-- Coordinates are placed near the capital city of each governorate.
-- =====================================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS saha_plus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saha_plus;

DROP TABLE IF EXISTS facility_specialty;
DROP TABLE IF EXISTS doctor;          -- table of an older version of the module (doctors are Saha+ users)
DROP TABLE IF EXISTS specialty;
DROP TABLE IF EXISTS facility;

-- ---------------------------------------------------------------------
-- Entity 1: facility (hospital, clinic, donation center)

-- ---------------------------------------------------------------------
-- ---------------------------------------------------------------------
-- ---------------------------------------------------------------------
CREATE TABLE facility (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name             VARCHAR(120) NOT NULL,
    type             ENUM('hospital', 'clinic', 'donation_center') NOT NULL,
    address          VARCHAR(200) NOT NULL,
    city             VARCHAR(80)  NOT NULL,
    governorate      VARCHAR(40)  NOT NULL,
    latitude         DECIMAL(9,6) NOT NULL,
    longitude        DECIMAL(9,6) NOT NULL,
    phone            VARCHAR(20)  NULL,
    emergency_status TINYINT(1)   NOT NULL DEFAULT 0,
    is_demo          TINYINT(1)   NOT NULL DEFAULT 0,
    -- Moderation (advanced business rule): a facility proposed by a user from the Front Office
    -- is 'pending' until an administrator approves or rejects it. Only 'approved' rows are public.
    status           ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
    submitted_by     INT UNSIGNED NULL,          -- id of the Saha+ account (table `user`) that proposed it; NULL = added by an admin
    rejection_reason VARCHAR(255) NULL,          -- filled by the administrator when the status is 'rejected'
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_facility_status (status),
    KEY idx_facility_submitted_by (submitted_by),
    -- Simple business rule: two facilities cannot have the same name in the same city.
    UNIQUE KEY uq_facility_name_city (name, city),
    -- Simple business rule: only hospitals and clinics can have an emergency service.
    CONSTRAINT chk_facility_emergency CHECK (emergency_status = 0 OR type IN ('hospital', 'clinic')),
    -- Tunisia only: the point must be inside the bounding box of the country.
    CONSTRAINT chk_facility_in_tunisia CHECK (latitude BETWEEN 30.20 AND 37.60 AND longitude BETWEEN 7.50 AND 11.65),
    -- Tunisia only: the governorate must be one of the 24.
    CONSTRAINT chk_facility_governorate CHECK (governorate IN (
        'Ariana', 'Béja', 'Ben Arous', 'Bizerte', 'Gabès', 'Gafsa', 'Jendouba', 'Kairouan',
        'Kasserine', 'Kébili', 'Le Kef', 'Mahdia', 'Manouba', 'Médenine', 'Monastir', 'Nabeul',
        'Sfax', 'Sidi Bouzid', 'Siliana', 'Sousse', 'Tataouine', 'Tozeur', 'Tunis', 'Zaghouan'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- Entity 2: specialty (a medical field offered by facilities)
-- ---------------------------------------------------------------------
CREATE TABLE specialty (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(60)  NOT NULL,
    description VARCHAR(255) NULL,
    category    ENUM('medical', 'surgical', 'diagnostic', 'emergency') NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    -- Simple business rule: two specialties cannot have the same name.
    UNIQUE KEY uq_specialty_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Link table (many-to-many): one row = "this facility offers this specialty"
-- ---------------------------------------------------------------------
CREATE TABLE facility_specialty (
    facility_id  INT UNSIGNED NOT NULL,
    specialty_id INT UNSIGNED NOT NULL,
    -- The pair is the primary key: the same specialty cannot be linked twice to the same facility.
    PRIMARY KEY (facility_id, specialty_id),
    KEY idx_fs_specialty (specialty_id),
    -- CASCADE: deleting a facility deletes its links.
    CONSTRAINT fk_fs_facility FOREIGN KEY (facility_id) REFERENCES facility (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    -- RESTRICT: a specialty still offered by a facility cannot be deleted.
    CONSTRAINT fk_fs_specialty FOREIGN KEY (specialty_id) REFERENCES specialty (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Specialties
-- ---------------------------------------------------------------------
INSERT INTO specialty (id, name, description, category) VALUES
( 1, 'General medicine',    'First consultation, common illnesses, follow-up and referral.', 'medical'),
( 2, 'Cardiology',          'Heart and blood vessels.',                                      'medical'),
( 3, 'Dermatology',         'Skin, hair and nails.',                                          'medical'),
( 4, 'Pediatrics',          'Babies, children and teenagers.',                                'medical'),
( 5, 'Gynecology',          'Women''s health, pregnancy and childbirth.',                      'surgical'),
( 6, 'Neurology',           'Brain, spinal cord and nerves.',                                 'medical'),
( 7, 'Ophthalmology',       'Eyes and vision.',                                               'surgical'),
( 8, 'Orthopedics',         'Bones, joints and muscles.',                                     'surgical'),
( 9, 'Dentistry',           'Teeth and mouth.',                                               'surgical'),
(10, 'Radiology',           'X-ray, scanner, MRI and ultrasound imaging.',                    'diagnostic'),
(11, 'Laboratory analysis', 'Blood tests and other medical analyses.',                        'diagnostic'),
(12, 'Emergency medicine',  'Urgent care, open day and night.',                               'emergency');
-- ---------------------------------------------------------------------
-- Demonstration facilities (fictional) – one hospital per governorate
-- ---------------------------------------------------------------------
INSERT INTO facility (id, name, type, address, city, governorate, latitude, longitude, phone, emergency_status, is_demo) VALUES
( 1, 'Demo Regional Hospital – Tunis',       'hospital', 'Demo address 1',  'Tunis',       'Tunis',       36.806500, 10.181500, NULL, 1, 1),
( 2, 'Demo Regional Hospital – Ariana',      'hospital', 'Demo address 2',  'Ariana',      'Ariana',      36.862500, 10.195600, NULL, 1, 1),
( 3, 'Demo Regional Hospital – Ben Arous',   'hospital', 'Demo address 3',  'Ben Arous',   'Ben Arous',   36.753100, 10.218900, NULL, 1, 1),
( 4, 'Demo Regional Hospital – Manouba',     'hospital', 'Demo address 4',  'Manouba',     'Manouba',     36.810100, 10.095600, NULL, 0, 1),
( 5, 'Demo Regional Hospital – Nabeul',      'hospital', 'Demo address 5',  'Nabeul',      'Nabeul',      36.456100, 10.737600, NULL, 1, 1),
( 6, 'Demo Regional Hospital – Zaghouan',    'hospital', 'Demo address 6',  'Zaghouan',    'Zaghouan',    36.402900, 10.142900, NULL, 0, 1),
( 7, 'Demo Regional Hospital – Bizerte',     'hospital', 'Demo address 7',  'Bizerte',     'Bizerte',     37.274400,  9.873900, NULL, 1, 1),
( 8, 'Demo Regional Hospital – Béja',        'hospital', 'Demo address 8',  'Béja',        'Béja',        36.725600,  9.181700, NULL, 1, 1),
( 9, 'Demo Regional Hospital – Jendouba',    'hospital', 'Demo address 9',  'Jendouba',    'Jendouba',    36.501100,  8.780200, NULL, 1, 1),
(10, 'Demo Regional Hospital – Le Kef',      'hospital', 'Demo address 10', 'Le Kef',      'Le Kef',      36.174200,  8.704900, NULL, 0, 1),
(11, 'Demo Regional Hospital – Siliana',     'hospital', 'Demo address 11', 'Siliana',     'Siliana',     36.084900,  9.370800, NULL, 0, 1),
(12, 'Demo Regional Hospital – Sousse',      'hospital', 'Demo address 12', 'Sousse',      'Sousse',      35.825600, 10.636900, NULL, 1, 1),
(13, 'Demo Regional Hospital – Monastir',    'hospital', 'Demo address 13', 'Monastir',    'Monastir',    35.764300, 10.811300, NULL, 1, 1),
(14, 'Demo Regional Hospital – Mahdia',      'hospital', 'Demo address 14', 'Mahdia',      'Mahdia',      35.504700, 11.062200, NULL, 1, 1),
(15, 'Demo Regional Hospital – Sfax',        'hospital', 'Demo address 15', 'Sfax',        'Sfax',        34.740600, 10.760300, NULL, 1, 1),
(16, 'Demo Regional Hospital – Kairouan',    'hospital', 'Demo address 16', 'Kairouan',    'Kairouan',    35.678100, 10.096300, NULL, 1, 1),
(17, 'Demo Regional Hospital – Kasserine',   'hospital', 'Demo address 17', 'Kasserine',   'Kasserine',   35.167600,  8.836500, NULL, 1, 1),
(18, 'Demo Regional Hospital – Sidi Bouzid', 'hospital', 'Demo address 18', 'Sidi Bouzid', 'Sidi Bouzid', 35.038200,  9.484900, NULL, 0, 1),
(19, 'Demo Regional Hospital – Gabès',       'hospital', 'Demo address 19', 'Gabès',       'Gabès',       33.881500, 10.098200, NULL, 1, 1),
(20, 'Demo Regional Hospital – Médenine',    'hospital', 'Demo address 20', 'Médenine',    'Médenine',    33.354900, 10.505500, NULL, 1, 1),
(21, 'Demo Regional Hospital – Tataouine',   'hospital', 'Demo address 21', 'Tataouine',   'Tataouine',   32.929700, 10.451800, NULL, 0, 1),
(22, 'Demo Regional Hospital – Gafsa',       'hospital', 'Demo address 22', 'Gafsa',       'Gafsa',       34.425000,  8.784200, NULL, 1, 1),
(23, 'Demo Regional Hospital – Tozeur',      'hospital', 'Demo address 23', 'Tozeur',      'Tozeur',      33.919700,  8.133500, NULL, 0, 1),
(24, 'Demo Regional Hospital – Kébili',      'hospital', 'Demo address 24', 'Kébili',      'Kébili',      33.704400,  8.969000, NULL, 0, 1),
-- Demonstration clinics (fictional)
(25, 'Demo Clinic – Tunis',    'clinic', 'Demo address 25', 'Tunis',    'Tunis',    36.818500, 10.171500, NULL, 0, 1),
(26, 'Demo Clinic – Ariana',   'clinic', 'Demo address 26', 'Ariana',   'Ariana',   36.874500, 10.185600, NULL, 0, 1),
(27, 'Demo Clinic – Sousse',   'clinic', 'Demo address 27', 'Sousse',   'Sousse',   35.837600, 10.626900, NULL, 1, 1),
(28, 'Demo Clinic – Sfax',     'clinic', 'Demo address 28', 'Sfax',     'Sfax',     34.752600, 10.750300, NULL, 0, 1),
(29, 'Demo Clinic – Nabeul',   'clinic', 'Demo address 29', 'Nabeul',   'Nabeul',   36.468100, 10.727600, NULL, 0, 1),
(30, 'Demo Clinic – Bizerte',  'clinic', 'Demo address 30', 'Bizerte',  'Bizerte',  37.286400,  9.863900, NULL, 0, 1),
(31, 'Demo Clinic – Gabès',    'clinic', 'Demo address 31', 'Gabès',    'Gabès',    33.893500, 10.088200, NULL, 0, 1),
(32, 'Demo Clinic – Médenine', 'clinic', 'Demo address 32', 'Médenine', 'Médenine', 33.366900, 10.495500, NULL, 0, 1),
-- Demonstration donation centers (fictional) – they offer no specialty
(33, 'Demo Blood Donation Center – Tunis',  'donation_center', 'Demo address 33', 'Tunis',  'Tunis',  36.795500, 10.194500, NULL, 0, 1),
(34, 'Demo Blood Donation Center – Sousse', 'donation_center', 'Demo address 34', 'Sousse', 'Sousse', 35.814600, 10.649900, NULL, 0, 1),
(35, 'Demo Blood Donation Center – Sfax',   'donation_center', 'Demo address 35', 'Sfax',   'Sfax',   34.729600, 10.773300, NULL, 0, 1),
(36, 'Demo Blood Donation Center – Gafsa',  'donation_center', 'Demo address 36', 'Gafsa',  'Gafsa',  34.414000,  8.797200, NULL, 0, 1);


-- ---------------------------------------------------------------------
-- Which facility offers which specialty
-- ---------------------------------------------------------------------
-- Main specialty of each regional hospital and of each clinic
INSERT INTO facility_specialty (facility_id, specialty_id) VALUES
( 2, 2), ( 3, 4), ( 4, 5), ( 5, 8), ( 7, 6), ( 8, 4), (10, 2), (12, 6), (13, 7), (14, 5),
(15, 2), (16, 4), (17, 8), (19, 2), (20, 3), (22, 4),
(25, 3), (25, 9), (26, 7), (26, 3), (27, 2), (27, 9), (28, 3), (28, 7),
(29, 9), (29, 4), (30, 2), (30, 6), (31, 9), (31, 3), (32, 8), (32, 7);
-- Every hospital offers general medicine and laboratory analysis
INSERT INTO facility_specialty (facility_id, specialty_id) SELECT id, 1 FROM facility WHERE type = 'hospital';
INSERT INTO facility_specialty (facility_id, specialty_id) SELECT id, 11 FROM facility WHERE type = 'hospital';
-- The big hospitals also have radiology
INSERT INTO facility_specialty (facility_id, specialty_id) SELECT id, 10 FROM facility WHERE type = 'hospital' AND governorate IN ('Tunis', 'Sfax', 'Sousse', 'Monastir');
-- Every facility with an emergency service offers emergency medicine
INSERT INTO facility_specialty (facility_id, specialty_id) SELECT id, 12 FROM facility WHERE emergency_status = 1;

-- ---------------------------------------------------------------------
-- Demonstration proposals made from the Front Office by the demo patient
-- account (user id 3 = patient@sahaplus.test in feature-User/database/user.sql).
-- They show the moderation workflow in the Back Office.
-- ---------------------------------------------------------------------
INSERT INTO facility (id, name, type, address, city, governorate, latitude, longitude, phone, emergency_status, is_demo, status, submitted_by, rejection_reason) VALUES
(37, 'Demo Clinic – Monastir (proposal)', 'clinic',   'Demo address 37', 'Monastir', 'Monastir', 35.771500, 10.826500, NULL, 0, 1, 'pending',  3, NULL),
(38, 'Demo Clinic – Kairouan (proposal)', 'clinic',   'Demo address 38', 'Kairouan', 'Kairouan', 35.690000, 10.110000, NULL, 0, 1, 'rejected', 3, 'The address is incomplete: please add the street name.');

INSERT INTO facility_specialty (facility_id, specialty_id) VALUES (37, 3), (37, 4), (38, 1);
