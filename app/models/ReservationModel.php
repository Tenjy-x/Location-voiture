<?php
namespace app\models;

class ReservationModel {
    private $db;

    // Colonnes renvoyées par tous les SELECT : la réservation + les infos de son statut.
    // s.code est renommé "statut" : on peut donc toujours écrire $r['statut'] === 'confirmee'.
    private $colonnes = "r.*, s.code AS statut, s.libelle AS statut_libelle, s.couleur AS statut_couleur, s.est_final";

    public function __construct($db) {
        $this->db = $db;
    }

    /*
     * DÉTECTION DE CONFLIT
     * Deux périodes [debut1, fin1] et [debut2, fin2] se chevauchent si :
     *     debut1 < fin2  ET  debut2 < fin1
     * On ignore les réservations annulées.
     */
    public function getConflits($idVehicule, $debut, $fin) {
        $st = $this->db->prepare("SELECT $this->colonnes
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE r.id_vehicule = ? AND s.code NOT IN ('annulee','refusee')
                                  AND r.date_debut < ? AND r.date_fin > ?
                                  ORDER BY r.date_debut");
        $st->execute([$idVehicule, $fin, $debut]);
        return $st->fetchAll();
    }

    // ---- Changements de statut ----

    // On passe toujours par le CODE du statut, jamais par son id (4, 5...)
    // Chaque changement est aussi noté dans historique_statut.
    private function ajouterHistorique($idReservation, $code) {
        $st = $this->db->prepare("INSERT INTO historique_statut (id_reservation, id_statut)
                                  VALUES (?, (SELECT id_statut FROM statut_reservation WHERE code = ?))");
        $st->execute([$idReservation, $code]);
    }

    private function changerStatut($idReservation, $code) {
        $st = $this->db->prepare("UPDATE reservation_voiture
                                  SET id_statut = (SELECT id_statut FROM statut_reservation WHERE code = ?),
                                      date_modification = datetime('now', 'localtime')
                                  WHERE id_reservation = ?");
        $st->execute([$code, $idReservation]);
        $this->ajouterHistorique($idReservation, $code);
    }

    // $data = [id_vehicule, id_utilisateur, date_debut, date_fin, motif]
    public function createReservation($data) {
        $st = $this->db->prepare("INSERT INTO reservation_voiture (id_vehicule, id_utilisateur, date_debut, date_fin, motif, id_statut)
                                  VALUES (?, ?, ?, ?, ?, (SELECT id_statut FROM statut_reservation WHERE code = 'en_attente'))");
        $st->execute($data);
        $this->ajouterHistorique($this->db->lastInsertId(), 'en_attente');
    }
    

    public function valider($id) {
        $this->changerStatut($id , 'confirmee');
    }

    public function refuser($id) {
        $this->changerStatut($id , 'refusee');
    }

    public function annuler($id) {
        $this->changerStatut($id, 'annulee');
    }

    // $data = [km_depart, km_retour, id_reservation]
    public function terminer($data) {
        $st = $this->db->prepare("UPDATE reservation_voiture SET km_depart = ?, km_retour = ? WHERE id_reservation = ?");
        $st->execute($data);
        $this->changerStatut($data[2], 'terminee');
    }

    // ---- Lectures ----

    public function getReservationById($id) {
        $st = $this->db->prepare("SELECT $this->colonnes
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE r.id_reservation = ?");
        $st->execute([$id]);
        return $st->fetch();
    }

    // Réservations d'un utilisateur, avec les infos du véhicule
    public function getReservationsByUser($idUtilisateur) {
        $st = $this->db->prepare("SELECT $this->colonnes, v.immatriculation, v.marque, v.modele,t.prix_jour
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN vehicule v ON v.id_vehicule = r.id_vehicule
                                  JOIN type_vehicule t ON t.id_type = v.id_type
                                  WHERE r.id_utilisateur = ?
                                  ORDER BY r.date_debut DESC");
        $st->execute([$idUtilisateur]);
        return $st->fetchAll();
    }

    // Toutes les réservations (gestionnaire / admin)
    public function getAllReservations() {
        $st = $this->db->prepare("SELECT $this->colonnes, v.immatriculation, v.marque, v.modele, u.nom, u.prenom, t.prix_jour
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN vehicule v ON v.id_vehicule = r.id_vehicule
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  JOIN type_vehicule t ON t.id_type = v.id_type
                                  ORDER BY r.date_debut DESC");
        $st->execute();
        return $st->fetchAll();
    }

    // Réservations à venir ou en cours d'un véhicule
    public function getReservationsAVenir($idVehicule) {
        $st = $this->db->prepare("SELECT $this->colonnes, u.nom, u.prenom, t.prix_jour
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  JOIN vehicule v ON v.id_vehicule = r.id_vehicule
                                  JOIN type_vehicule t ON t.id_type = v.id_type
                                  WHERE r.id_vehicule = ? AND s.code IN ('en_attente' , 'confirmee') AND r.date_fin > datetime('now', 'localtime')
                                  ORDER BY r.date_debut");
        $st->execute([$idVehicule]);
        return $st->fetchAll();
    }

    // Historique d'un véhicule (passées, annulées ou terminées)
    public function getHistorique($idVehicule) {
        $st = $this->db->prepare("SELECT $this->colonnes, u.nom, u.prenom
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  WHERE r.id_vehicule = ? AND (s.code NOT IN ('en_attente' , 'confirmee') OR r.date_fin <= datetime('now', 'localtime'))
                                  ORDER BY r.date_debut DESC");
        $st->execute([$idVehicule]);
        return $st->fetchAll();
    }

    // Réservations d'un mois (pour le calendrier)
    public function getReservationsEntre($debut, $fin) {
        $st = $this->db->prepare("SELECT $this->colonnes, v.immatriculation, u.nom, u.prenom
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN vehicule v ON v.id_vehicule = r.id_vehicule
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  WHERE s.code NOT IN ('annulee', 'refusee') AND r.date_debut < ? AND r.date_fin > ?
                                  ORDER BY r.date_debut");
        $st->execute([$fin, $debut]);
        return $st->fetchAll();
    }

    // Tous les changements de statut d'une réservation
    public function getHistoriqueStatut($idReservation) {
        $st = $this->db->prepare("SELECT h.date_changement, s.code, s.libelle, s.couleur
                                  FROM historique_statut h
                                  JOIN statut_reservation s ON s.id_statut = h.id_statut
                                  WHERE h.id_reservation = ?
                                  ORDER BY h.date_changement, h.id_historique");
        $st->execute([$idReservation]);
        return $st->fetchAll();
    }

    public function getEnRetard(){
        $st = $this->db->prepare("SELECT $this->colonnes, v.immatriculation, v.marque, v.modele, u.nom, u.prenom
        FROM reservation_voiture r
        JOIN statut_reservation s ON s.id_statut = r.id_statut
        JOIN vehicule v ON v.id_vehicule = r.id_vehicule
        JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
        WHERE s.code = 'confirmee' AND r.date_fin < datetime('now', 'localtime')
        ORDER BY r.date_fin");

        $st->execute();
        return $st->fetchAll();
    }

    public function compterPeriodes($debut, $fin){
        $st = $this->db->prepare("SELECT COUNT(*) AS total
        FROM reservation_voiture r
        JOIN statut_reservation s ON s.id_statut = r.id_statut
        WHERE s.code <> 'annulee' AND r.date_debut < ? AND r.date_fin > ?");

        $st->execute([$fin, $debut]);
        return (int) $st->fetch()['total'];
    }

    public function getReservationsParJour($debut, $fin){
        $st = $this->db->prepare("SELECT date(r.date_debut) AS jour, COUNT(*) AS total
        FROM reservation_voiture r
        JOIN statut_reservation s ON s.id_statut = r.id_statut
        WHERE s.code <> 'annulee' AND r.date_debut < ? AND r.date_fin > ?
        GROUP BY date(r.date_debut)
        ORDER BY jour");

        $st->execute([$fin, $debut]);
        $resultat = [];
        while ($row = $st->fetch()) {
            $resultat[$row['jour']] = (int) $row['total'];
        }
        return $resultat;
    }

    // Nombre de réservations en attente de validation (à traiter maintenant)
    public function compterEnAttente(){
        $st = $this->db->prepare("SELECT COUNT(*) AS total
        FROM reservation_voiture r
        JOIN statut_reservation s ON s.id_statut = r.id_statut
        WHERE s.code = 'en_attente'");
        $st->execute();
        return (int) $st->fetch()['total'];
    }

    // Chiffre d'affaires des réservations confirmées ou terminées démarrant sur la période
    public function chiffreAffaires($debut, $fin){
        $st = $this->db->prepare("SELECT r.date_debut, r.date_fin, t.prix_jour
        FROM reservation_voiture r
        JOIN statut_reservation s ON s.id_statut = r.id_statut
        JOIN vehicule v ON v.id_vehicule = r.id_vehicule
        JOIN type_vehicule t ON t.id_type = v.id_type
        WHERE s.code IN ('confirmee', 'terminee')
        AND r.date_debut >= ? AND r.date_debut < ?");
        $st->execute([$debut, $fin]);

        $total = 0;
        foreach ($st->fetchAll() as $r) {
            $total += \app\utils\Tarif::total($r['date_debut'], $r['date_fin'], $r['prix_jour']);
        }
        return $total;
    }
}
