# Tableau de suivi du projet

Ce fichier fournit un tableau de suivi importable/reproductible dans GitHub Projects. Le zip d'origine ne contenait pas de dépôt distant ni d'identifiant de Project Board : aucun tableau GitHub en ligne ne peut donc être modifié depuis ce dossier.

## Terminé dans cette version

| Élément | État |
|---|---|
| CRUD BloodStock | Terminé |
| CRUD Facility | Terminé |
| Réservation, suivi, annulation | Terminé |
| Modification et suppression d'un rendez-vous donneur | Terminé |
| Suppression administrative d'un rendez-vous actif | Terminé |
| Transitions de statut contrôlées | Terminé |
| Incrément du stock après passage à effectué | Terminé |
| Délai de 56 jours côté serveur | Terminé |
| Limite d'un rendez-vous actif par donneur | Terminé |
| Unicité SQL des créneaux actifs | Terminé |
| Validation PHP/JavaScript et messages par champ | Terminé |
| Modèles POO, getters et méthodes métier | Terminé |
| Classe Validator | Terminée |
| Documentation des règles métiers | Terminée |
| Suppression de la vue admin inutilisée | Terminée |

## À faire avant une vraie mise en production

- [ ] Tester les parcours dans XAMPP avec une copie de la base.
- [ ] Vérifier les données réelles des centres et les seuils avec l'organisme compétent.
- [ ] Changer le mot de passe administrateur de démonstration.
- [ ] Configurer HTTPS et les variables d'environnement.
- [ ] Ajouter un compte donneur persistant si nécessaire.
- [ ] Ajouter journal d'audit et sauvegardes automatiques.

## Flux Git recommandé

- `feat/facility-crud` — gestion des centres.
- `feat/appointment-management` — édition/suppression.
- `feat/business-rules` — transitions, délai, stock.
- `refactor/models-validator` — POO et validation.
- `docs/business-rules` — documentation et consignes.
