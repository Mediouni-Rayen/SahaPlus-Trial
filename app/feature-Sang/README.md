# Saha+ — Module Don de sang

Version finalisée du module « Don de sang », préparée à partir du dossier `sang.zip` et des ressources visuelles communes de `shared.zip`.

## Fonctionnalités livrées

- Interface responsive harmonisée avec le kit Saha+ : navigation, hero, illustrations SVG, cartes, tableaux et pied de page.
- Carte des centres, filtre PMR, besoins urgents et matrice de compatibilité.
- Réservation d’un don avec centre, groupe sanguin, date et créneau horaire.
- Code de suivi individuel (format `DON-XXXXXXXX`) et page de consultation de statut.
- Espace administrateur : gestion des stocks, rendez-vous, indicateurs et graphiques CSS.
- Libellés de statuts et d’urgence en français.
- Sécurité : `password_hash` / `password_verify`, jetons CSRF sur tous les formulaires POST, régénération de session, cookies HttpOnly/SameSite, limitation des tentatives de connexion et requêtes PDO préparées.

## Installation locale (XAMPP)

1. Décompresser le dossier `don_sang_final` dans `C:\xampp\htdocs\`.
2. Démarrer Apache et MySQL dans XAMPP.
3. Ouvrir phpMyAdmin, importer `database/schema.sql`.
4. Vérifier les paramètres dans `config/config.php` (par défaut MySQL `root` sans mot de passe).
5. Ouvrir `http://localhost/don_sang_final/index.php`.

Pour une ancienne installation dont les tables existent déjà, faire une sauvegarde puis exécuter `database/migration_v2.sql` au lieu de réimporter le schéma. Le schéma initial ne supprime plus la base existante.

## Connexion administrateur de démonstration

- URL : `http://localhost/don_sang_final/index.php?r=login`
- Mot de passe initial : `ChangeMe-2026!`

**Important :** changez ce mot de passe avant toute mise en ligne. Le mot de passe n’est pas stocké en clair : le hash bcrypt se trouve dans `config/config.php`. Pour déployer, définissez la variable d’environnement `ADMIN_PASSWORD_HASH` avec le résultat de :

```bash
php -r "echo password_hash('VOTRE_MOT_DE_PASSE', PASSWORD_DEFAULT), PHP_EOL;"
```

Puis définissez aussi `DB_HOST`, `DB_NAME`, `DB_USER` et `DB_PASS`. Ne publiez jamais le hash ni les identifiants de la base dans un dépôt public.

## Notes fonctionnelles

- Le code de suivi est affiché après la réservation : conservez-le pour retrouver le statut même depuis un autre navigateur.
- Les créneaux sont proposés de 08 h à 12 h et de 13 h à 15 h. Un créneau par centre et par date ne peut pas être réservé deux fois tant que la première demande est en attente ou confirmée.
- La vérification d’éligibilité côté navigateur est indicative. La décision médicale appartient au personnel habilité.
- Les centres, coordonnées, stocks de démonstration et règles d’éligibilité doivent être vérifiés et adaptés par l’équipe du projet avant usage réel.
- Les tuiles cartographiques utilisent Leaflet et OpenStreetMap ; Google Fonts et Leaflet sont chargés depuis leurs CDN.

## Arborescence

```text
don_sang_final/
├── app/Controllers/
├── app/Models/
├── app/Views/
├── assets/css/app.css
├── assets/js/
├── config/config.php
├── database/schema.sql
├── database/migration_v2.sql
├── docs/CAHIER_DES_CHARGES.md
└── shared/assets/       # ressources graphiques communes Saha+
```
