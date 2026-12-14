<?php
namespace app\models;

class VehiculeModel {
    private $db;

    // Occupé = réservé en ce moment et pas encore rendu
    const OCCUPE = "EXISTS (SELECT 1 FROM ligne_reservation l
                            JOIN reservation_voiture r ON r.id_reservation = l.id_reservation
                            JOIN statut_reservation s ON s.id_statut = r.id_statut
                            WHERE l.id_vehicule = v.id_vehicule AND s.code = 'confirmee' AND l.km_retour IS NULL
                            AND r.date_debut <= datetime('now', 'localtime') AND r.date_fin > datetime('now', 'localtime'))";

    // On ne trie que sur ces colonnes, jamais sur ce que l'utilisateur envoie
    private $colonnesTri = ['immatriculation', 'marque', 'modele', 'nom_type', 'nb_places', 'kilometrage'];

    public function __construct($db) {
        $this->db = $db;
    }

    private function construireFiltre($filtres, &$params) {
        $where = "WHERE v.deleted_at IS NULL";

        if (!empty($filtres['recherche'])) {
            $where .= " AND (v.immatriculation LIKE ? OR v.marque LIKE ? OR v.modele LIKE ?)";
            $mot = '%' . $filtres['recherche'] . '%';
            $params[] = $mot;
            $params[] = $mot;
            $params[] = $mot;
        }
        if (!empty($filtres['type'])) {
            $where .= " AND v.id_type = ?";
            $params[] = $filtres['type'];
        }
        
        if ($filtres['dispo'] === 'disponible') {
            $where .= " AND v.statut = 'disponible' AND NOT " . self::OCCUPE;
        } elseif ($filtres['dispo'] === 'indisponible') {
            $where .= " AND (v.statut <> 'disponible' OR " . self::OCCUPE . ")";
        } elseif ($filtres['dispo'] === 'maintenance') {
            $where .= " AND v.statut = 'maintenance'";
        }
        return $where;
    }

    public function countVehicules($filtres) {
        $params = [];
        $where = $this->construireFiltre($filtres, $params);
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM vehicule v $where");
        $st->execute($params);
        return $st->fetch()['total'];
    }

    public function compterTotalActifs(){
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM vehicule WHERE deleted_at IS NULL");
        $st->execute();
        return (int) $st->fetch()['total'];
    }

    public function compterMaintenance(){
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM vehicule WHERE deleted_at IS NULL AND statut = 'maintenance'");
        $st->execute();
        return (int) $st->fetch()['total'];
    }

    // Nombre de véhicules disponibles maintenant (actifs, pas en maintenance, pas occupés)
    public function compterDisponibles(){
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM vehicule v
                                  WHERE v.deleted_at IS NULL AND v.statut = 'disponible' AND NOT " . self::OCCUPE);
        $st->execute();
        return (int) $st->fetch()['total'];
    }

    public function getVehicules($filtres, $page, $parPage) {
        $params = [];
        $where = $this->construireFiltre($filtres, $params);

        $tri = in_array($filtres['tri'], $this->colonnesTri) ? $filtres['tri'] : 'immatriculation';
        $ordre = $filtres['ordre'] === 'desc' ? 'DESC' : 'ASC';
        $decalage = ($page - 1) * $parPage;

        $sql = "SELECT v.*, t.nom_type,t.prix_jour,
                    " . self::OCCUPE . " AS occupe
                FROM vehicule v
                JOIN type_vehicule t ON t.id_type = v.id_type
                $where
                ORDER BY $tri $ordre
                LIMIT $parPage OFFSET $decalage";
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function getVehiculeById($id) {
        $st = $this->db->prepare("SELECT v.*, t.nom_type,t.prix_jour FROM vehicule v JOIN type_vehicule t ON t.id_type = v.id_type
                                  WHERE v.id_vehicule = ? AND v.deleted_at IS NULL");
        $st->execute([$id]);
        return $st->fetch();
    }

    public function getVehiculesDisponibles() {
        $st = $this->db->prepare("SELECT v.*, t.nom_type,t.prix_jour FROM vehicule v
        JOIN type_vehicule t ON t.id_type = v.id_type
        WHERE v.deleted_at IS NULL AND v.statut = 'disponible' ORDER BY v.marque, v.modele");
        $st->execute();
        return $st->fetchAll();
    }

    public function createVehicule($data) {
        $st = $this->db->prepare("INSERT INTO vehicule (immatriculation, marque, modele, id_type, nb_places, kilometrage, statut)
                                  VALUES (?, ?, ?, ?, ?, ?, ?) RETURNING id_vehicule");
        $st->execute($data);
        return $st->fetch()['id_vehicule'];
    }

    public function updateVehicule($data) {
        $st = $this->db->prepare("UPDATE vehicule SET immatriculation = ?, marque = ?, modele = ?, id_type = ?, nb_places = ?, statut = ?
                                  WHERE id_vehicule = ?");
        $st->execute($data);
    }

    public function immatriculationExiste($immatriculation, $idIgnore = 0) {
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM vehicule WHERE immatriculation = ? AND id_vehicule <> ?");
        $st->execute([$immatriculation, $idIgnore]);
        return $st->fetch()['total'] > 0;
    }

    public function desactiver($id) {
        $st = $this->db->prepare("UPDATE vehicule SET deleted_at = datetime('now', 'localtime') WHERE id_vehicule = ?");
        $st->execute([$id]);
    }

    public function restaurer($id) {
        $st = $this->db->prepare("UPDATE vehicule SET deleted_at = NULL WHERE id_vehicule = ? AND deleted_at IS NOT NULL");
        $st->execute([$id]);
    }

    // Un élément de la corbeille : on ne filtre pas sur deleted_at
    public function getVehiculeInclusSupprime($id) {
        $st = $this->db->prepare("SELECT v.*, t.nom_type, t.prix_jour FROM vehicule v
                                  JOIN type_vehicule t ON t.id_type = v.id_type
                                  WHERE v.id_vehicule = ?");
        $st->execute([$id]);
        return $st->fetch();
    }

    public function getVehiculesSupprimes() {
        $st = $this->db->prepare("SELECT v.*, t.nom_type FROM vehicule v
                                  JOIN type_vehicule t ON t.id_type = v.id_type
                                  WHERE v.deleted_at IS NOT NULL
                                  ORDER BY v.deleted_at DESC");
        $st->execute();
        return $st->fetchAll();
    }

    public function compterReservations($id) {
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM ligne_reservation WHERE id_vehicule = ?");
        $st->execute([$id]);
        return (int) $st->fetch()['total'];
    }

    public function aReservationsAVenir($id) {
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM ligne_reservation l
                                  JOIN reservation_voiture r ON r.id_reservation = l.id_reservation
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE l.id_vehicule = ? AND s.code IN ('en_attente', 'confirmee')
                                  AND l.km_retour IS NULL AND r.date_fin > datetime('now', 'localtime')");
        $st->execute([$id]);
        return (int) $st->fetch()['total'];
    }

    public function supprimerDefinitivement($id) {
        $st = $this->db->prepare("DELETE FROM vehicule WHERE id_vehicule = ?");
        $st->execute([$id]);
    }

    public function updateKilometrage($id, $km) {
        $st = $this->db->prepare("UPDATE vehicule SET kilometrage = ? WHERE id_vehicule = ?");
        $st->execute([$km, $id]);
    }

    public function addHistoriqueKm($data) {
        $st = $this->db->prepare("INSERT INTO historique_kilometrage (id_vehicule, kilometrage, id_reservation) VALUES (?, ?, ?)");
        $st->execute($data);
    }

    public function getHistoriqueKm($id) {
        $st = $this->db->prepare("SELECT * FROM historique_kilometrage WHERE id_vehicule = ? ORDER BY date_releve DESC");
        $st->execute([$id]);
        return $st->fetchAll();
    }


}
