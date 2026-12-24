# Checklist de tests — Saha+

À effectuer sur Windows après installation dans `C:\xampp\htdocs\don_sang_complet`.

## Démarrage et base de données

- [ ] Apache et MySQL démarrent dans XAMPP.
- [ ] `pdo_mysql` et `mbstring` sont activés dans PHP.
- [ ] `schema.sql` s'importe sans erreur dans phpMyAdmin.
- [ ] La page d'accueil s'ouvre sans erreur PHP et sans erreur console.
- [ ] Les centres de démonstration apparaissent sur la carte (si Internet est disponible).

## Parcours donneur

- [ ] Réservation avec données valides et code `DON-XXXXXXXX` affiché.
- [ ] Le code de suivi retrouve la demande ; un code invalide affiche un message précis.
- [ ] Le suivi refuse plus de tentatives que la limite configurée.
- [ ] Nom vide, trop long, avec chiffres ou symboles rejeté ; nom arabe accepté.
- [ ] Téléphone `........`, `123`, `+21612345678` rejeté ; téléphone tunisien de 8 chiffres accepté.
- [ ] E-mail valide accepté, e-mail mal formé rejeté.
- [ ] Anonymat : nom et contact sont désactivés et ignorés côté serveur.
- [ ] Date passée, dimanche, date à plus de 60 jours rejetés.
- [ ] Créneau passé ou déjà réservé désactivé dans la liste et rejeté côté serveur.
- [ ] Deux réservations concurrentes sur le même créneau : une seule doit réussir.
- [ ] Un donneur ne peut pas créer un deuxième rendez-vous actif.
- [ ] Après un don marqué effectué, le délai métier de 56 jours est appliqué.
- [ ] Un rendez-vous en attente peut être modifié ; les erreurs conservent les valeurs saisies.
- [ ] Un rendez-vous confirmé ne peut pas être modifié.
- [ ] Annulation et suppression affichent un état de succès/échec cohérent.

## Administration

- [ ] Connexion avec le hash configuré ; mot de passe incorrect rejeté.
- [ ] Sixième tentative rapprochée depuis la même IP limitée.
- [ ] Session admin expirée après 30 minutes d'inactivité.
- [ ] Stock entier entre 0 et 1000 accepté ; `-1`, `1.5`, `1e3`, texte et `1001` rejetés.
- [ ] Niveau d'urgence recalculé selon la quantité.
- [ ] Centre avec nom/ville valides accepté ; doublon nom + ville rejeté.
- [ ] Coordonnées hors plage tunisienne rejetées.
- [ ] Suppression d'un centre utilisé par des rendez-vous refusée.
- [ ] Transitions de statut interdites rejetées ; `done` incrémente le stock une seule fois.

## Sécurité et robustesse

- [ ] POST sans jeton CSRF retourne HTTP 419.
- [ ] Injection HTML affichée comme texte, jamais exécutée.
- [ ] Injection SQL dans les champs ne modifie pas la requête.
- [ ] Honeypot rempli ou formulaire envoyé trop rapidement rejeté.
- [ ] JavaScript désactivé : la validation PHP bloque les entrées invalides.
- [ ] Vérifier la navigation clavier, le focus, les erreurs de champs et la largeur mobile.

## Limites à vérifier / fonctionnalités non livrées

- Le questionnaire d'éligibilité visible sur la page reste indicatif côté navigateur ; il n'est pas encore un verrou serveur avant réservation.
- QR code, fichier calendrier `.ics`, export CSV, journal d'audit consultable, filtres/pagination avancés, carte thermique et capacité multi-places ne sont pas inclus dans cette livraison.
- Une validation intégrale des parcours nécessite un serveur MySQL/XAMPP Windows ; elle ne peut pas être certifiée depuis l'environnement de préparation.
