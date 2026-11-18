DROP DATABASE IF EXISTS don_de_sang;
CREATE DATABASE don_de_sang CHARACTER SET utf8mb4;
USE don_de_sang;
CREATE TABLE facilities(
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, city VARCHAR(80),
  lat DECIMAL(9,6) NOT NULL, lng DECIMAL(9,6) NOT NULL, `accessible` TINYINT(1) NOT NULL DEFAULT 1);
CREATE TABLE blood_stocks(
  id INT AUTO_INCREMENT PRIMARY KEY,
  bloodType ENUM('O-','O+','A-','A+','B-','B+','AB-','AB+') NOT NULL,
  quantity INT NOT NULL DEFAULT 0,
  urgencyLevel ENUM('normal','low','critical') NOT NULL DEFAULT 'normal',
  facility_id INT NOT NULL,
  updatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE(facility_id,bloodType),
  FOREIGN KEY(facility_id) REFERENCES facilities(id) ON DELETE CASCADE);
CREATE TABLE donation_appointments(
  id INT AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(32) NOT NULL, facility_id INT NOT NULL,
  bloodType ENUM('O-','O+','A-','A+','B-','B+','AB-','AB+') NOT NULL,
  `date` DATE NOT NULL,
  status ENUM('pending','confirmed','done','cancelled') NOT NULL DEFAULT 'pending',
  is_anonymous TINYINT(1) NOT NULL DEFAULT 0, name VARCHAR(120) NULL, contact VARCHAR(120) NULL,
  FOREIGN KEY(facility_id) REFERENCES facilities(id));
-- Coordonnées approximatives et accessibilité de démonstration : à vérifier / corriger
INSERT INTO facilities(name,city,lat,lng,`accessible`) VALUES
('Centre National de Transfusion Sanguine','Tunis',36.8065,10.1475,1),
('Hôpital Charles Nicolle','Tunis',36.8019,10.1658,1),
('Hôpital La Rabta','Tunis',36.8062,10.1569,0),
('Hôpital Habib Thameur','Tunis',36.7937,10.1723,1),
('Hôpital Abderrahmen Mami','Ariana',36.8610,10.1960,1),
('Hôpital Mongi Slim','La Marsa',36.8741,10.3220,0);
INSERT INTO blood_stocks(facility_id,bloodType,quantity,urgencyLevel) VALUES
(1,'O-',5,'low'),(1,'A-',3,'critical'),(1,'AB-',2,'critical'),(1,'O+',40,'normal'),
(2,'B-',4,'critical'),(2,'A+',35,'normal'),(3,'O-',8,'low'),(3,'B+',20,'normal'),
(4,'AB+',10,'low'),(5,'O+',30,'normal'),(6,'A-',6,'low');
