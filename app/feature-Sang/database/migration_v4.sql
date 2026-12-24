-- Migration v4 : plafond de stock réaliste (MySQL 8.0+).
-- Sauvegarder la base avant exécution. Cette migration suppose que migration_v3.sql a été appliquée.
-- Vérifier les quantités avant de modifier la contrainte :
-- SELECT id, facility_id, bloodType, quantity FROM blood_stocks WHERE quantity > 1000;
-- Corriger manuellement les lignes retournées avant de poursuivre.
ALTER TABLE blood_stocks DROP CHECK chk_blood_stock_quantity;
ALTER TABLE blood_stocks ADD CONSTRAINT chk_blood_stock_quantity CHECK (quantity >= 0 AND quantity <= 1000);
