-- Migration v3 : règles métier, protection contre les doubles réservations et capacité des stocks.
-- Faire une sauvegarde avant exécution. MySQL 8.0+ recommandé.
-- 1) Vérifier d'abord qu'aucun créneau actif n'est déjà dupliqué :
-- SELECT facility_id, `date`, time_slot, COUNT(*) AS total
-- FROM donation_appointments
-- WHERE status IN ('pending','confirmed')
-- GROUP BY facility_id, `date`, time_slot HAVING COUNT(*) > 1;
-- Si cette requête retourne des lignes, résoudre manuellement les doublons avant de continuer.
-- Vérifier aussi les donneurs ayant plusieurs rendez-vous actifs :
-- SELECT user_id, COUNT(*) AS total FROM donation_appointments
-- WHERE status IN ('pending','confirmed') GROUP BY user_id HAVING COUNT(*) > 1;

ALTER TABLE donation_appointments
  ADD COLUMN active_slot_key VARCHAR(180)
  GENERATED ALWAYS AS (
    CASE WHEN status IN ('pending','confirmed')
      THEN CONCAT(facility_id, ':', `date`, ':', time_slot)
      ELSE NULL
    END
  ) STORED,
  ADD UNIQUE KEY uq_active_slot (active_slot_key),
  ADD COLUMN active_donor_key VARCHAR(64)
  GENERATED ALWAYS AS (CASE WHEN status IN ('pending','confirmed') THEN user_id ELSE NULL END) STORED,
  ADD UNIQUE KEY uq_active_donor (active_donor_key);

ALTER TABLE blood_stocks
  ADD CONSTRAINT chk_blood_stock_quantity CHECK (quantity >= 0 AND quantity <= 100000);
