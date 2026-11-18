# Entités
- BloodStock (0..*) ── (1) Facility ; DonationAppointment → Facility
- BloodStock : id, bloodType, quantity, urgencyLevel (normal/low/critical), facility_id, updatedAt
- DonationAppointment : id, user_id, facility_id, bloodType, date, status (pending/confirmed/done/cancelled)
# Cas d'usage
- Visiteur : matrice de compatibilité, besoins urgents, carte des centres
- Patient : éligibilité, réserver (nom + coordonnées ou anonyme), annuler
- Admin : gérer stocks, gérer rendez-vous
