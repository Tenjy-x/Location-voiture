<?php
namespace app\models;

// Journal des actions sensibles. On n'y écrit jamais de mot de passe ni de jeton.
class AuditModel {
    private $db;

    // Libellés affichés pour chaque code d'action
    private static $libelles = [
        'connexion_echouee'              => 'Connexion échouée',
        'connexion_bloquee'              => 'Connexion bloquée (trop de tentatives)',
        'changement_role'                => 'Changement de rôle',
        'suppression_vehicule'           => 'Suppression logique d\'un véhicule',
        'restauration_vehicule'          => 'Restauration d\'un véhicule',
        'suppression_definitive_vehicule' => 'Suppression définitive d\'un véhicule',
        'desactivation_utilisateur'      => 'Désactivation d\'un utilisateur',
        'reactivation_utilisateur'       => 'Réactivation d\'un utilisateur',
        'suppression_definitive_utilisateur' => 'Suppression définitive d\'un utilisateur',
    ];

    public function __construct($db) {
        $this->db = $db;
    }

    public static function libelle($action) {
        return self::$libelles[$action] ?? $action;
    }

    public function enregistrer($idUtilisateur, $action, $cible = null, $details = null, $ip = null) {
        $st = $this->db->prepare("INSERT INTO audit_log (id_utilisateur, action, cible, details, adresse_ip)
                                  VALUES (?, ?, ?, ?, ?)");
        $st->execute([$idUtilisateur ?: null, $action, $cible, $details, $ip]);
    }

    // Filtres : action, auteur (utilisateur) et période
    private function construireFiltre($filtres, &$params) {
        $where = "WHERE 1 = 1";

        if (!empty($filtres['action'])) {
            $where .= " AND a.action = ?";
            $params[] = $filtres['action'];
        }
        if (!empty($filtres['utilisateur'])) {
            $where .= " AND a.id_utilisateur = ?";
            $params[] = (int) $filtres['utilisateur'];
        }
        if (!empty($filtres['date_debut'])) {
            $where .= " AND date(a.date_action) >= date(?)";
            $params[] = $filtres['date_debut'];
        }
        if (!empty($filtres['date_fin'])) {
            $where .= " AND date(a.date_action) <= date(?)";
            $params[] = $filtres['date_fin'];
        }
        return $where;
    }

    public function compter($filtres) {
        $params = [];
        $where = $this->construireFiltre($filtres, $params);
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM audit_log a $where");
        $st->execute($params);
        return (int) $st->fetch()['total'];
    }

    public function lister($filtres, $page, $parPage) {
        $params = [];
        $where = $this->construireFiltre($filtres, $params);
        $decalage = ($page - 1) * $parPage;

        $sql = "SELECT a.*, u.prenom, u.nom, u.email
                FROM audit_log a
                LEFT JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
                $where
                ORDER BY a.date_action DESC, a.id_log DESC
                LIMIT $parPage OFFSET $decalage";
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    // Liste les actions réellement présentes pour le filtre
    public function actionsDisponibles() {
        $st = $this->db->prepare("SELECT DISTINCT action FROM audit_log ORDER BY action");
        $st->execute();
        return array_column($st->fetchAll(), 'action');
    }
}
