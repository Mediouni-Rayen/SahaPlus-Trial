-- À exécuter une seule fois sur une installation existante (MySQL 8+).
ALTER TABLE donation_appointments
 ADD COLUMN time_slot VARCHAR(20) NOT NULL DEFAULT '09:00-10:00' AFTER `date`,
 ADD COLUMN tracking_code VARCHAR(20) NULL AFTER contact,
 ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;
UPDATE donation_appointments SET tracking_code=CONCAT('OLD-',LPAD(id,8,'0')) WHERE tracking_code IS NULL;
ALTER TABLE donation_appointments MODIFY tracking_code VARCHAR(20) NOT NULL;
CREATE UNIQUE INDEX uq_tracking_code ON donation_appointments(tracking_code);
CREATE INDEX idx_slot ON donation_appointments(facility_id,`date`,time_slot,status);
