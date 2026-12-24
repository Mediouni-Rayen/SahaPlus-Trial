# Argumentaire de soutenance — Saha+ (module Don de sang)

## Présentation

Saha+ est une application web de gestion des dons de sang organisée en deux espaces : un Front Office pour les donneurs et un Back Office pour les administrateurs des centres. Le projet est réalisé en PHP sans framework, avec une architecture MVC, une base MySQL et PDO.

## Points techniques à expliquer

- **MVC** : les routes orientent les requêtes vers des contrôleurs ; les modèles portent l'accès aux données et les règles métier ; les vues affichent les informations.
- **POO** : les entités `Facility`, `BloodStock` et `DonationAppointment` portent leurs données et des méthodes métier. Les méthodes `fromRow()` permettent l'hydratation depuis les résultats SQL.
- **PDO** : toutes les requêtes utilisent des paramètres préparés, ce qui sépare les données utilisateur de la requête SQL.
- **Transactions** : création et changement de statut d'un rendez-vous sont protégés par des transactions. Le passage à `done` et l'incrément du stock sont atomiques.
- **Contraintes SQL** : clés étrangères, index uniques générés pour empêcher les doublons de rendez-vous actifs, contraintes de quantité.
- **Validation** : le navigateur guide l'utilisateur, mais PHP valide à nouveau les données ; les règles importantes ne reposent jamais uniquement sur JavaScript.
- **Sécurité** : jetons CSRF, échappement HTML, mots de passe hachés, sessions protégées, limitation des tentatives et requêtes préparées.

## Démonstration conseillée en 5 minutes

1. Accueil : présenter les centres et les besoins en stocks.
2. Front Office : réserver un créneau avec un groupe sanguin et expliquer le code de suivi.
3. Contrôle de saisie : montrer un téléphone invalide, une date refusée et l'anonymat.
4. Suivi : retrouver la demande avec le code.
5. Back Office : modifier un stock, confirmer le rendez-vous puis le passer à effectué ; montrer l'incrément du stock.
6. Terminer en présentant rapidement les tables SQL et la séparation MVC.

## Transparence sur le périmètre

Cette livraison améliore les validations, les règles de réservation et la sécurité existantes. Les fonctionnalités avancées QR/ICS, audit consultable, export CSV, filtres/pagination, carte thermique et éligibilité vérifiée côté serveur restent des étapes ultérieures et ne doivent pas être présentées comme déjà terminées.
