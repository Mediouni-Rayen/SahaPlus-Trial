# 🩸 Santé – Plateforme de don de sang

Application web (PHP / MySQL) qui relie **donneurs**, **centres de transfusion** et **administrateurs** : suivre les stocks de sang, repérer les besoins urgents, localiser les hôpitaux accessibles sur une carte et réserver un don.

## Fonctionnalités

| Profil | Ce qu'il peut faire |
|---|---|
| **Visiteur** | Voir la carte des centres, consulter les besoins urgents, consulter la matrice de compatibilité |
| **Patient / Donneur** | Vérifier son éligibilité, réserver un rendez-vous (avec nom et coordonnées **ou en anonyme**), annuler son rendez-vous |
| **Administrateur** | Gérer les stocks de sang, gérer les rendez-vous (statuts) |

### La carte
- Carte interactive (Leaflet + OpenStreetMap) intégrée à la page d'accueil.
- Marqueurs colorés selon l'état du stock : 🟢 normal · 🟠 besoin · 🔴 critique.
- Filtre **Accès PMR uniquement**.
- Bouton **Le plus proche de moi** : géolocalisation, 3 centres les plus proches avec la distance en km, lien d'itinéraire.
- Fenêtre d'information par centre avec lien direct vers la prise de rendez-vous.

## Technologies
PHP 8+ (PDO) · MySQL / MariaDB · HTML5 · CSS3 · JavaScript · [Leaflet](https://leafletjs.com) 1.9.4 · OpenStreetMap

## Structure du projet

```
sante-app/
├── index.php                          → redirige vers le module
├── README.md
├── shared/css/theme.css               → thème vert pastel commun
└── feature-BloodDonation/
    ├── index.php                      → point d'entrée (routeur)
    ├── app/
    │   ├── Controllers/
    │   │   ├── Front/   HomeController, BookingController
    │   │   └── Back/    StockController, AppointmentAdminController
    │   ├── Models/      Database, Facility, BloodStock, DonationAppointment
    │   ├── Views/       layout_front.php, layout.php, pages/front, pages/back
    │   ├── helpers.php
    │   └── routes.php
    ├── assets/          css/app.css, js/map.js, js/app.js
    ├── config/config.php
    ├── database/schema.sql
    └── docs/CAHIER_DES_CHARGES.md
```

## Pages
- Présentation : http://localhost:8000/feature-Presentation/index.php (page d'accueil du projet)
- Application : http://localhost:8000/feature-BloodDonation/index.php (barre rouge Visiteur / Patient / Admin)

## Installation (VS Code)

**Prérequis** : PHP 8.0+ avec l'extension `pdo_mysql`, MySQL ou MariaDB (XAMPP / WAMP / Laragon), une connexion internet (tuiles de la carte et Leaflet).

1. **Base de données** : démarrer MySQL, ouvrir phpMyAdmin, importer `feature-BloodDonation/database/schema.sql` (crée la base `don_de_sang`, les tables et des données de démonstration).
2. **Configuration** : adapter `feature-BloodDonation/config/config.php` (hôte, utilisateur, mot de passe MySQL, mot de passe admin).
3. **Lancement** : ouvrir le dossier `sante-app` dans VS Code, puis dans le terminal, **à la racine** :
   ```bash
   php -S localhost:8000
   ```
4. Ouvrir http://localhost:8000

> Lancer le serveur depuis la racine est important : sinon le dossier `shared/` n'est pas servi et le style ne s'applique pas.

## Accès administrateur
- URL : http://localhost:8000/feature-BloodDonation/index.php?r=login
- Mot de passe par défaut : `admin123` → **à modifier** dans `config/config.php` (`admin_password`).

## Routes

| Méthode | Route (`?r=`) | Description |
|---|---|---|
| GET | `home` | Carte, besoins urgents, compatibilité |
| GET / POST | `book` | Éligibilité, formulaire de réservation, mes rendez-vous |
| POST | `cancel` | Annuler un rendez-vous |
| GET / POST | `login` · GET `logout` | Connexion / déconnexion admin |
| GET | `admin` | Gestion des stocks |
| POST | `stock/save` · `stock/delete` | Ajouter, modifier, supprimer un stock |
| GET | `admin/appointments` | Gestion des rendez-vous |
| POST | `admin/appointments/status` | Changer le statut d'un rendez-vous |

## Modèle de données

```
BloodStock (0..*) ── (1) Facility (1) ── (0..*) DonationAppointment
```

- **facilities** : id, name, city, lat, lng, accessible
- **blood_stocks** : id, bloodType (O- … AB+), quantity, urgencyLevel (normal / low / critical), facility_id, updatedAt
- **donation_appointments** : id, user_id, facility_id, bloodType, date, status (pending / confirmed / done / cancelled), is_anonymous, name, contact

**Règles**
- Niveau d'urgence automatique : quantité < 5 → `critical`, < 15 → `low`, sinon `normal` (modifiable à la main par l'admin).
- Éligibilité : âge 18 à 65 ans, poids ≥ 50 kg, dernier don il y a au moins 8 semaines, bonne santé.
- Don anonyme : nom et coordonnées ne sont **pas enregistrés** ; le rendez-vous est rattaché à une session navigateur pour pouvoir l'annuler.

## Ajouter ou modifier un hôpital
Ajouter une ligne dans la table `facilities` (phpMyAdmin) avec ses coordonnées GPS (`lat`, `lng`) et `accessible` = 1 ou 0. Il apparaît automatiquement sur la carte.
> Les coordonnées et l'accessibilité fournies dans `schema.sql` sont des **données de démonstration approximatives** : à vérifier avant tout usage réel.

## Dépannage

| Problème | Solution |
|---|---|
| « Erreur base de données » | Importer `schema.sql` et vérifier `config/config.php` |
| `could not find driver` | Activer `extension=pdo_mysql` dans `php.ini` |
| Page sans style | Lancer `php -S` depuis la racine `sante-app` |
| Carte grise / vide | Vérifier la connexion internet (Leaflet et tuiles OSM) |
| « Le plus proche de moi » ne répond pas | Autoriser la localisation dans le navigateur (fonctionne sur `localhost`) |
| Port 8000 occupé | Utiliser un autre port : `php -S localhost:8080` |

## Limites connues
- Pas de protection CSRF, mot de passe admin unique stocké dans la config : convient à un projet pédagogique, pas à une mise en production.
- Pas de gestion de comptes utilisateurs : le patient est identifié par sa session navigateur.
- Les stocks ne sont pas décrémentés automatiquement quand un don passe à `done`.

## Pistes d'amélioration
Comptes utilisateurs et authentification, protection CSRF, mise à jour automatique des stocks, notifications par e-mail/SMS, tableau de bord avec statistiques, export PDF/Excel, autres modules (`feature-AI`, `feature-BodyAtlas`…).
