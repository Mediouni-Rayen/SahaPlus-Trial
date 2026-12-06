# Saha+ — Gestion des dons de sang

Application pédagogique PHP 8 / MySQL, architecture MVC faite main, PDO, JavaScript natif et interface française responsive. Compatible avec XAMPP sous Windows.

## 1. Prérequis

- XAMPP avec PHP 8.1 ou supérieur et MySQL/MariaDB.
- Extension PHP activée : `pdo_mysql` (nécessaire pour la connexion MySQL).
- Navigateur récent. Une connexion Internet est nécessaire pour les polices Google et la carte Leaflet ; les formulaires et l'administration ne dépendent pas de la carte.

Dans `C:\xampp\php\php.ini`, vérifier que ces lignes sont actives (sans `;`) :

```ini
extension=pdo_mysql
```

Redémarrer Apache après toute modification de `php.ini`.

## 2. Installation neuve sous XAMPP

1. Décompresser le dossier `don_sang_complet` dans `C:\xampp\htdocs\`.
2. Ouvrir le panneau XAMPP et démarrer **Apache** et **MySQL**.
3. Ouvrir `http://localhost/phpmyadmin`.
4. Choisir **Importer**, sélectionner `database/schema.sql`, puis lancer l'importation. Le script crée `don_de_sang` et les tables de démonstration.
5. Ouvrir `config/config.php` et vérifier les paramètres de connexion. Par défaut : hôte `127.0.0.1`, base `don_de_sang`, utilisateur `root`, mot de passe vide (configuration XAMPP locale classique).
6. Créer votre hash de mot de passe administrateur depuis **XAMPP Shell** :

```bash
php -r "echo password_hash('VotreMotDePasseFort', PASSWORD_DEFAULT), PHP_EOL;"
```

Copier le hash obtenu dans `config/config.php` à la clé `admin_password_hash`, ou définir la variable d'environnement `ADMIN_PASSWORD_HASH`. Ne jamais mettre le mot de passe en clair dans le code ou dans Git.
7. Ouvrir `http://localhost/don_sang_complet/index.php`.

Pour se connecter, ouvrir le lien **Admin** et utiliser le mot de passe choisi à l'étape 6.

## 3. Mise à jour d'une base existante

- Faire une sauvegarde via phpMyAdmin avant toute migration.
- Ne pas réimporter `schema.sql` dans une base déjà utilisée.
- Vérifier que les migrations v2 et v3 ont déjà été appliquées. Si la base correspond à la version précédente du projet (avec la contrainte `chk_blood_stock_quantity` créée par v3), exécuter `database/migration_v4.sql` dans phpMyAdmin.
- La migration v4 abaisse le maximum de stock à 1000. Avant de l'exécuter, vérifier qu'aucune quantité n'est supérieure à 1000 avec la requête commentée dans le fichier.

## 4. Configuration

Les variables d'environnement prises en charge sont :

- `DB_HOST` (défaut `127.0.0.1`)
- `DB_NAME` (défaut `don_de_sang`)
- `DB_USER` (défaut `root`)
- `DB_PASS` (défaut vide)
- `ADMIN_PASSWORD_HASH` (hash créé avec `password_hash`)

`config/config.example.php` est un modèle de configuration. Les identifiants réels ne doivent pas être commités.

## 5. Fonctionnalités présentes

- Front Office : accueil, carte des centres, besoins en stocks, réservation, anonymat, liste personnelle, modification/annulation, suivi par code.
- Back Office : connexion, tableau de bord, stocks, rendez-vous, gestion des centres.
- Règles métier conservées : créneaux prédéfinis, un rendez-vous actif par donneur, un rendez-vous actif par centre/créneau/date, délai de 56 jours après un don marqué effectué, transitions de statuts et incrément du stock dans une transaction.
- Contrôles renforcés : validation serveur des champs, validation JavaScript, téléphone tunisien réel, code de suivi normalisé, date maximale de 60 jours, dimanche fermé par défaut, créneaux passés/occupés, limitation des tentatives par IP, CSRF, échappement HTML, requêtes préparées, honeypot, session admin limitée à 30 minutes.
- Les créneaux sont centralisés dans `DonationAppointment::SLOTS` et leur disponibilité est consultable via `GET index.php?r=slots&facility=ID&date=YYYY-MM-DD`.

## 6. Paramètres à confirmer

- Dimanche est considéré fermé par défaut ; adapter `notClosedDay()` si les centres ont d'autres jours d'ouverture.
- Le délai de 56 jours et les bornes d'âge/poids sont des règles indicatives de démonstration, pas un avis médical. La décision d'aptitude appartient au personnel de santé.
- Les centres, coordonnées, stocks et données de démonstration doivent être vérifiés auprès des établissements.
- La capacité est actuellement d'un seul rendez-vous actif par centre/créneau/date. Le système multi-places n'est pas activé.

## 7. Vérification

Voir `docs/TESTS.md`, `docs/CONTROLE_DE_SAISIE.md`, `docs/GIT_WORKFLOW.md` et `docs/ARGUMENTAIRE_SOUTENANCE.md`. Les vérifications automatisées effectuées sur cette livraison sont la syntaxe PHP, la syntaxe JavaScript et des cas unitaires du validateur. Le fonctionnement MySQL/XAMPP doit être confirmé sur le poste Windows avec les extensions ci-dessus : l'environnement de préparation ne contient pas le pilote `pdo_mysql` ni un serveur MySQL.

## 8. Arborescence

```text
don_sang_complet/
├── app/Controllers/{Front,Back}/
├── app/Models/
├── app/Views/{pages,layouts}/
├── assets/{css,js}/
├── shared/assets/{css,js,img}/
├── config/
├── database/{schema.sql,migration_v2.sql,migration_v3.sql,migration_v4.sql}
└── docs/
```
