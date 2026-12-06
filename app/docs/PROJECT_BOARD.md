# Project Board — Saha+

## Terminé dans cette livraison
- [x] Corriger le message de suppression d'un rendez-vous.
- [x] Centraliser les créneaux dans `DonationAppointment::SLOTS`.
- [x] Corriger la validation du téléphone et des codes de suivi.
- [x] Ajouter la validation des dates, jours fermés et créneaux passés.
- [x] Préserver les valeurs et erreurs lors de la modification d'un rendez-vous.
- [x] Ajouter l'endpoint JSON de disponibilité des créneaux.
- [x] Corriger la validation du stock et fixer son maximum applicatif à 1000.
- [x] Ajouter la limitation de tentatives par IP et par session pour le suivi, et par IP pour l'administration.
- [x] Ajouter l'expiration de session admin et le honeypot de réservation.
- [x] Ajouter l'hydratation des entités POO et l'utiliser dans le contrôleur / la vue de stock.
- [x] Ajouter `migration_v4.sql`, documentation et checklist.

## À faire — fonctionnalités spéciales
- [ ] Éligibilité en deux étapes, validée et conservée côté serveur (délais à confirmer auprès du CNTS).
- [ ] Suggestion intelligente des centres selon le groupe sanguin.
- [ ] QR code et export calendrier `.ics`.
- [ ] Recherche, filtres, tri, pagination et export CSV admin.
- [ ] Carte thermique des stocks et graphiques avancés.
- [ ] Journal d'audit avec page de consultation.
- [ ] Modale de confirmation des transitions de statut.
- [ ] Carte Leaflet cliquable pour choisir les coordonnées d'un centre.
- [ ] Durcir les en-têtes CSP et SRI selon les ressources réellement utilisées.
- [ ] Tests d'intégration complets sous Windows/XAMPP et MySQL 8.

## En cours / à vérifier sur le poste XAMPP
- [ ] Appliquer `migration_v4.sql` sur une copie de la base existante.
- [ ] Tester les parcours complets et les requêtes concurrentes.
- [ ] Vérifier l'affichage responsive et l'accessibilité clavier.
