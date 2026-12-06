# Workflow Git sous Windows

Le ZIP livré contient le projet de travail. Pour conserver l'historique du dépôt GitHub privé, intégrer les fichiers dans le clone local du dépôt cible, puis créer une branche dédiée.

Ouvrir PowerShell :

```powershell
cd C:\Users\ASUS\Esprit-PW-2A8-2027-SahaPlus

git status
git switch main
# Si le dépôt utilise master au lieu de main : git switch master

git pull --ff-only origin main
# Si la branche principale est master : git pull --ff-only origin master

git switch -c feature-sang-don-de-sang
```

Copier le contenu du dossier extrait (adapter uniquement le chemin de la source si elle est différente) :

```powershell
robocopy C:\xampp\htdocs\don_sang_complet . /E /XD .git
```

Commits conseillés, en vérifiant `git status` après chaque étape :

```powershell
# Correctifs de réservation et validation
 git add app/Models/Validator.php app/Controllers/Front/BookingController.php app/Views/pages/front/book.php app/Views/pages/front/edit_booking.php app/Views/pages/front/track.php
 git add app/helpers.php index.php app/routes.php assets/js/app.js assets/js/map.js
 git commit -m "fix(booking): renforcer la validation et corriger les erreurs"

# Créneaux, stocks et gestion des centres
 git add app/Models/DonationAppointment.php app/Models/BloodStock.php app/Models/Facility.php
 git add app/Controllers/Back/StockController.php app/Controllers/Back/FacilityAdminController.php
 git add app/Views/pages/back/stocks.php app/Views/pages/back/facilities.php assets/css/app.css
 git commit -m "feat(slots): afficher les disponibilites et securiser les saisies"

# Configuration, migration et documentation
 git add config .gitignore database/schema.sql database/migration_v4.sql README.md docs tests
 git commit -m "docs(db): documenter installation XAMPP et migration v4"

git push -u origin feature-sang-don-de-sang
```

Ne pas pousser directement sur `main` ou `master`. Ouvrir ensuite une Pull Request vers la branche principale du dépôt.

## Cartes à créer dans GitHub Projects

| Carte | Critères d'acceptation | Colonne |
|---|---|---|
| Validation centralisée | Règles nom, téléphone, e-mail, date, quantité et suivi testées côté PHP | Terminé |
| Correction modification rendez-vous | Erreurs et anciennes valeurs restent sur l'écran d'édition | Terminé |
| Disponibilité des créneaux | Endpoint JSON et créneaux passés/complets désactivés | Terminé |
| Protection anti-abus | Limites IP/session, honeypot et expiration de session admin | Terminé |
| Migration plafond stock | Base existante mise à jour vers un maximum de 1000 | À faire / validation XAMPP |
| Questionnaire d'éligibilité serveur | Résultat stocké en session et contrôlé avant réservation ; règles médicales validées CNTS | À faire |
| Suggestion de centre | Centres triés selon le stock du groupe sanguin sélectionné | À faire |
| QR et calendrier | QR code scannable et fichier ICS importable | À faire |
| Back Office avancé | Recherche, filtres, pagination, CSV protégé contre formules | À faire |
| Journal d'audit | Événements métier consultables sans stocker de données personnelles inutiles | À faire |
| Tests d'intégration XAMPP | Tous les scénarios de `TESTS.md` réussissent sous Windows/MySQL | À faire |
