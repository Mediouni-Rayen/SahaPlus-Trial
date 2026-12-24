# Contrôle de saisie — Saha+

La validation PHP est toujours prioritaire. La validation JavaScript améliore l'expérience mais peut être désactivée : le serveur doit alors rejeter les données invalides.

| Champ | Règle serveur | Contrôle navigateur |
|---|---|---|
| Nom complet | 2 à 60 caractères, lettres latines/arabes, espaces, apostrophes et tirets | Contrôle à la perte de focus et avant envoi |
| Contact | E-mail valide ou téléphone tunisien de 8 chiffres (indicatif +216/00216 facultatif) | Contrôle en direct après interaction |
| Date | Format strict, aujourd'hui à +60 jours, dimanche fermé | `min`, `max` et validation de formulaire |
| Créneau | Liste centralisée, créneau non passé, disponibilité vérifiée au serveur | Chargement des disponibilités via `GET ?r=slots` |
| Centre | Identifiant existant | Champ obligatoire |
| Groupe sanguin | Valeur de `BloodStock::TYPES` | Liste contrôlée |
| Quantité | Entier de 0 à 1000 | `min`, `max`, contrôle JS |
| Code de suivi | `DON-` suivi de 8 caractères hexadécimaux | Normalisation majuscule + regex |
| Centre (nom/ville) | Longueur et caractères autorisés, doublon nom + ville refusé | Attributs HTML5 |
| Coordonnées | Latitude 30–38, longitude 7–12, six décimales max | `min`, `max`, `step` |

## Cas de test

- Nom vide, un caractère, chiffres, HTML, caractères arabes : rejetés sauf nom conforme.
- Téléphone `........`, `123`, `+21612345678` : rejetés ; numéro tunisien de 8 chiffres valide accepté.
- E-mail mal formé ou avec espaces : rejeté.
- Date invalide, passée, au-delà de 60 jours ou dimanche : rejetée.
- Créneau passé ou déjà réservé : rejeté par le serveur.
- Quantité `-1`, `1.5`, `1e3`, texte ou supérieure à 1000 : rejetée.
- Centre inexistant, groupe inconnu, code de suivi mal formé : rejetés.
- POST sans jeton CSRF : réponse 419.
- Tentatives de suivi et de connexion excessives : limitation par IP côté serveur.
