# Cahier des charges — Saha+ / Don de sang

## 1. Présentation
Application web pédagogique PHP/MySQL avec un Front Office donneur et un Back Office administrateur. Interface en français, contexte tunisien.

## 2. Architecture
- Front controller `index.php` et table de routes `app/routes.php`.
- Contrôleurs séparés `Front` / `Back`.
- Modèles orientés objet et accès aux données exclusivement par PDO et requêtes préparées.
- Vues PHP sans requêtes SQL.
- JavaScript natif pour l'assistance à la saisie et la disponibilité des créneaux.

## 3. Entités et relations
- `Facility` : centre, ville, coordonnées, accessibilité. Un centre possède plusieurs stocks et rendez-vous.
- `BloodStock` : groupe, quantité, urgence. Unique par centre + groupe. Quantité applicative : 0 à 1000. Seuils : critique si moins de 5, faible si moins de 15, normal sinon.
- `DonationAppointment` : donneur de session, centre, groupe, date, créneau, statut et code de suivi unique. Les méthodes métier `canBeEdited()` et `canBeCancelled()` exposent les transitions permises.

## 4. Front Office
- Accueil, centres, carte et besoins urgents.
- Réservation, anonymat, liste des rendez-vous de la session.
- Modification d'une demande en attente, annulation et suppression autorisées.
- Suivi par code `DON-XXXXXXXX`.
- Disponibilité des créneaux consultable par l'endpoint JSON `GET ?r=slots`.

## 5. Back Office
- Connexion administrateur, tableau de bord et statistiques.
- Gestion des stocks et des centres.
- Consultation des demandes et changement de statut selon les règles métier.

## 6. Règles métier
1. Créneaux officiels : 08–09, 09–10, 10–11, 11–12, 13–14 et 14–15.
2. Un seul rendez-vous actif par donneur.
3. Un seul rendez-vous actif par centre/date/créneau.
4. Dimanche fermé par défaut ; dates réservables limitées à aujourd'hui + 60 jours.
5. Un délai de 56 jours est contrôlé après un don `done`.
6. Transitions : `pending` vers `confirmed` ou `cancelled`, puis `confirmed` vers `done` ou `cancelled`. Les états finaux sont terminaux.
7. Le passage à `done` augmente le stock du groupe dans le centre dans la même transaction.
8. Le donneur ne modifie que ses rendez-vous `pending`.
9. La suppression d'un centre utilisé par des rendez-vous est refusée.

## 7. Contrôle de saisie
- Nom : 2 à 60 caractères, lettres latines/arabes, espaces, apostrophes et tirets.
- Contact : e-mail valide ou téléphone tunisien de 8 chiffres, indicatif facultatif.
- Date stricte, plage de 60 jours, fermeture dominicale et créneau non passé.
- Quantité : entier 0 à 1000.
- Code de suivi : `DON-` + huit caractères hexadécimaux.
- Centre : nom/ville validés, doublon nom + ville refusé, coordonnées dans la plage indicative de la Tunisie.
- La validation PHP est l'autorité finale ; JavaScript ne fait qu'améliorer l'expérience.

## 8. Sécurité
- CSRF sur tous les POST, requêtes PDO préparées, échappement HTML.
- Mot de passe admin haché ; hash configuré via environnement ou fichier de configuration local.
- Cookies de session HttpOnly/SameSite, régénération à la connexion et expiration admin après 30 minutes d'inactivité.
- Limitation serveur des tentatives de connexion et de suivi via fichiers temporaires verrouillés.
- Honeypot sur le formulaire de réservation.

## 9. Limites connues et évolutions
L'éligibilité affichée actuellement est indicative côté navigateur et ne verrouille pas la réservation côté serveur. Le questionnaire médical doit être finalisé avec les délais officiels validés par le CNTS. QR/ICS, export CSV, journal d'audit consultable, filtres/pagination, carte thermique et capacité multi-places restent à développer. L'application est un projet éducatif et ne remplace pas une décision médicale.
