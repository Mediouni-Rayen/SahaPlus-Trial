<?php
/** Données de présentation du projet (contenu statique, sans base de données). */
class Project {
    static function hero(): array {
        return [
            'badge'  => 'Projet web · Gestion des dons',
            'title1' => 'Chaque don compte,',
            'title2' => 'chaque goutte',
            'title3' => 'aussi.',
            'text'   => 'Une plateforme qui relie donneurs, centres de transfusion et administrateurs : suivre les stocks, repérer les besoins urgents et réserver un don en quelques clics.',
        ];
    }

    static function actors(): array {
        return [
            ['icon' => '👀', 'name' => 'Visiteur', 'items' => ['Consulter la matrice de compatibilité', 'Voir les besoins urgents en sang']],
            ['icon' => '💚', 'name' => 'Patient / Donneur', 'items' => ['Vérifier son éligibilité', 'Réserver un rendez-vous (option anonyme)', 'Annuler son rendez-vous']],
            ['icon' => '🛠️', 'name' => 'Administrateur', 'items' => ['Gérer les stocks de sang', 'Gérer les rendez-vous']],
        ];
    }

    /** Chaque champ : name, [pk], [note], [pills] */
    static function entities(): array {
        return [
            ['name' => 'BloodStock', 'fields' => [
                ['name' => 'id', 'pk' => true],
                ['name' => 'bloodType', 'note' => 'O- … AB+'],
                ['name' => 'quantity'],
                ['name' => 'urgencyLevel', 'pills' => ['normal', 'low', 'critical']],
                ['name' => 'facility_id'],
                ['name' => 'updatedAt'],
            ]],
            ['name' => 'Facility', 'fields' => [
                ['name' => 'id', 'pk' => true],
                ['name' => 'name'],
                ['name' => 'city'],
                ['name' => 'lat · lng'],
                ['name' => 'accessible'],
            ]],
            ['name' => 'DonationAppointment', 'fields' => [
                ['name' => 'id', 'pk' => true],
                ['name' => 'user_id'],
                ['name' => 'facility_id'],
                ['name' => 'bloodType'],
                ['name' => 'date'],
                ['name' => 'status', 'note' => 'pending · confirmed · done · cancelled'],
            ]],
        ];
    }

    static function steps(): array {
        return [
            ['title' => 'Éligibilité', 'text' => 'Âge, poids, délai depuis le dernier don et état de santé sont contrôlés.'],
            ['title' => 'Réservation', 'text' => 'Choix du centre, du groupe sanguin et de la date, avec nom et coordonnées… ou en anonyme.'],
            ['title' => 'Validation', 'text' => "L'administrateur passe le rendez-vous de <em>pending</em> à <em>confirmed</em>."],
            ['title' => 'Don réalisé', 'text' => 'Le rendez-vous passe à <em>done</em> et le stock est mis à jour.'],
        ];
    }

    static function strengths(): array {
        return [
            ['icon' => '🕶️', 'title' => 'Don anonyme', 'text' => 'Une case à cocher suffit : nom et coordonnées ne sont pas enregistrés.'],
            ['icon' => '🚨', 'title' => "Alertes d'urgence", 'text' => "Le niveau d'urgence est calculé automatiquement selon la quantité en stock."],
            ['icon' => '🧬', 'title' => 'Compatibilité claire', 'text' => "Une matrice visuelle donneur → receveur pour comprendre en un coup d'œil."],
        ];
    }

    static function technologies(): array {
        return ['HTML5', 'CSS3', 'JavaScript', 'PHP (MVC)', 'MySQL', 'Leaflet', 'VS Code'];
    }

    static function stats(): array {
        return [
            ['value' => count(self::actors()), 'label' => "profils d'utilisateurs"],
            ['value' => 8, 'label' => 'groupes sanguins'],
            ['value' => 4, 'label' => 'statuts de rendez-vous'],
        ];
    }
}
