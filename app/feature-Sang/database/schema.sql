CREATE DATABASE IF NOT EXISTS don_de_sang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE don_de_sang;
CREATE TABLE IF NOT EXISTS facilities(
 id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,city VARCHAR(80),lat DECIMAL(9,6) NOT NULL,lng DECIMAL(9,6) NOT NULL,`accessible` TINYINT(1) NOT NULL DEFAULT 1
);
CREATE TABLE IF NOT EXISTS blood_stocks(
 id INT AUTO_INCREMENT PRIMARY KEY,bloodType ENUM('O-','O+','A-','A+','B-','B+','AB-','AB+') NOT NULL,quantity INT NOT NULL DEFAULT 0,
 urgencyLevel ENUM('normal','low','critical') NOT NULL DEFAULT 'normal',facility_id INT NOT NULL,
 updatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,UNIQUE KEY uq_facility_blood(facility_id,bloodType),CHECK (quantity >= 0 AND quantity <= 100000),
 FOREIGN KEY(facility_id) REFERENCES facilities(id) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS donation_appointments(
 id INT AUTO_INCREMENT PRIMARY KEY,user_id VARCHAR(64) NOT NULL,facility_id INT NOT NULL,
 bloodType ENUM('O-','O+','A-','A+','B-','B+','AB-','AB+') NOT NULL,`date` DATE NOT NULL,
 time_slot VARCHAR(20) NOT NULL DEFAULT '09:00-10:00',
 status ENUM('pending','confirmed','done','cancelled') NOT NULL DEFAULT 'pending',
 is_anonymous TINYINT(1) NOT NULL DEFAULT 0,name VARCHAR(120) NULL,contact VARCHAR(120) NULL,
 tracking_code VARCHAR(20) NOT NULL UNIQUE,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 active_slot_key VARCHAR(180) GENERATED ALWAYS AS (CASE WHEN status IN ('pending','confirmed') THEN CONCAT(facility_id, ':', `date`, ':', time_slot) ELSE NULL END) STORED,
 active_donor_key VARCHAR(64) GENERATED ALWAYS AS (CASE WHEN status IN ('pending','confirmed') THEN user_id ELSE NULL END) STORED,
 INDEX idx_slot(facility_id,`date`,time_slot,status),UNIQUE KEY uq_active_slot(active_slot_key),UNIQUE KEY uq_active_donor(active_donor_key),
 FOREIGN KEY(facility_id) REFERENCES facilities(id)
);
INSERT INTO facilities(name,city,lat,lng,`accessible`) SELECT * FROM (
 SELECT 'Centre National de Transfusion Sanguine','Tunis',36.8065,10.1475,1 UNION ALL
 SELECT 'Hôpital Charles Nicolle','Tunis',36.8019,10.1658,1 UNION ALL
 SELECT 'Hôpital La Rabta','Tunis',36.8062,10.1569,0 UNION ALL
 SELECT 'Hôpital Habib Thameur','Tunis',36.7937,10.1723,1 UNION ALL
 SELECT 'Hôpital Abderrahmen Mami','Ariana',36.8610,10.1960,1 UNION ALL
 SELECT 'Hôpital Mongi Slim','La Marsa',36.8741,10.3220,0
) AS seed WHERE NOT EXISTS(SELECT 1 FROM facilities LIMIT 1);
INSERT INTO blood_stocks(facility_id,bloodType,quantity,urgencyLevel)
SELECT * FROM (SELECT 1,'O-',5,'low' UNION ALL SELECT 1,'A-',3,'critical' UNION ALL SELECT 1,'AB-',2,'critical' UNION ALL SELECT 1,'O+',40,'normal' UNION ALL SELECT 2,'B-',4,'critical' UNION ALL SELECT 2,'A+',35,'normal' UNION ALL SELECT 3,'O-',8,'low' UNION ALL SELECT 3,'B+',20,'normal' UNION ALL SELECT 4,'AB+',10,'low' UNION ALL SELECT 5,'O+',30,'normal' UNION ALL SELECT 6,'A-',6,'low') seed
WHERE NOT EXISTS(SELECT 1 FROM blood_stocks LIMIT 1);
