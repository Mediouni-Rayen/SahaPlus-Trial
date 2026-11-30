# Cahier des charges — Saha+ / Don de sang

## 1. Présentation
Application web PHP/MySQL de gestion des dons de sang. Elle comporte un Front Office destiné aux donneurs et un Back Office réservé aux administrateurs.

## 2. Architecture technique
- Architecture MVC : `index.php`, `app/routes.php`, contrôleurs Front/Back, modèles et vues.
- PHP orienté objet pour les entités `Facility`, `BloodStock` et `DonationAppointment`.
- Accès aux données par PDO via la classe `Database` (instance PDO singleton) et requêtes préparées.
- Classe `Validator` dédiée à la validation.
- MySQL / InnoDB recommandé ; encodage UTF-8 `utf8mb4`.
- JavaScript natif pour les validations d’interface et l’éligibilité indicative.

## 3. Entités et relations
### Facility
Attributs : id, name, city, lat, lng, accessible.
- Un centre possède plusieurs stocks.
- Un centre peut accueillir plusieurs rendez-vous.
- Suppression interdite si des rendez-vous y sont liés.

### BloodStock
Attributs : id, facilityId, bloodType, quantity, urgencyLevel.
- Un stock appartient à un centre.
- Contrainte unique : un seul stock par centre et groupe sanguin.
- Quantité autorisée : 0 à 100000.
- `isCritical()` indique si le niveau est critique.
- Le niveau automatique est critique si quantité < 5, faible si quantité < 15, normal sinon.

### DonationAppointment
Attributs : id, userId, facilityId, bloodType, date, timeSlot, status.
- Un rendez-vous appartient à un donneur de session et à un centre.
- `cancel()` indique si l’état permet une annulation.
- Les rendez-vous sont suivis par un code unique.
- États : pending, confirmed, done, cancelled.

## 4. Fonctionnalités — Front Office
- Afficher les centres, les besoins urgents et la compatibilité sanguine.
- Réserver un créneau de don.
- Choisir un mode anonyme.
- Afficher ses rendez-vous sur la session courante.
- Consulter un rendez-vous à l’aide de son code de suivi.
- Annuler un rendez-vous pending ou confirmed.
- Modifier un rendez-vous pending (centre, date, horaire et groupe sanguin).
- Supprimer un rendez-vous pending ou confirmed.

## 5. Fonctionnalités — Back Office
- Connexion et déconnexion administrateur.
- Tableau de bord et statistiques.
- CRUD BloodStock.
- CRUD Facility.
- Consulter les rendez-vous.
- Changer le statut en respectant les transitions métier.
- Supprimer un rendez-vous actif.

## 6. Règles métiers simples
1. Un créneau ne peut être réservé qu'une fois par centre, date et horaire lorsqu'il est actif (pending ou confirmed).
2. Une date passée est interdite.
3. Une seule ligne de stock existe par centre et groupe sanguin.
4. Le niveau d'urgence dépend de la quantité selon les seuils définis.
5. L'annulation par le donneur est permise uniquement pour pending ou confirmed.
6. La connexion admin est limitée à cinq tentatives sur une fenêtre de quinze minutes.
7. La quantité de stock ne peut être négative ni dépasser 100000.

## 7. Règles métiers avancées
1. Un donneur ne peut conserver qu'un seul rendez-vous actif à la fois (contrôle applicatif et index unique SQL).
2. Un délai minimum de 56 jours est vérifié côté serveur entre deux dons ayant le statut done.
3. Transitions autorisées : pending → confirmed ou cancelled ; confirmed → done ou cancelled. Les états done et cancelled sont terminaux.
4. Lors du passage confirmed → done, le stock du groupe sanguin du rendez-vous augmente de 1 dans le centre concerné.
5. Le changement d'état et l'incrément du stock sont exécutés dans une transaction SQL. Une transition vers done ne peut donc créditer le stock qu'une seule fois.
6. Un donneur ne peut modifier que ses rendez-vous pending.
7. Les rendez-vous done et cancelled ne peuvent pas être supprimés par l'administration.
8. La suppression d'un centre est bloquée lorsqu'il existe des rendez-vous associés.

## 8. Validation et sécurité
- Validation serveur des champs, des formats, des dates, des quantités, des identifiants et des statuts.
- Messages d’erreur associés aux champs dans le formulaire de réservation.
- Validation JavaScript complémentaire ; elle ne remplace jamais la validation PHP.
- Jeton CSRF sur chaque formulaire POST.
- Requêtes préparées PDO.
- Échappement des données affichées.
- Hash de mot de passe administrateur avec `password_hash` et vérification par `password_verify`.
- Régénération de session à la connexion et cookies HttpOnly/SameSite.
- Limitation des tentatives de connexion.

## 9. Hors périmètre / évolutions possibles
- Authentification persistante des donneurs et récupération de compte.
- Gestion multi-administrateurs avec rôles.
- Notifications SMS/e-mail.
- Journal d'audit complet.
- Intégration à un système médical réel et validation de l’éligibilité par un professionnel.
- Protection anti-CSRF sur les requêtes AJAX si de telles routes sont ajoutées.
