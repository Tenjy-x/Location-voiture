<?php
namespace app\models;

use app\utils\Tarif;

/*
 * Une réservation fonctionne comme une COMMANDE :
 *   - reservation_voiture = l'en-tête (qui, quand, pourquoi, statut, total)
 *   - ligne_reservation   = les lignes (un véhicule par ligne, avec son prix et son sous-total)
 * Le total est recalculé (recalculerTotal) à chaque ajout ou retrait de ligne.
 */
class ReservationModel {
    private $db;

    // Colonnes de l'en-tête + les infos de son statut.
    // s.code est renommé "statut" : on peut donc toujours écrire $r['statut'] === 'confirmee'.
    private $colonnes = "r.*, s.code AS statut, s.libelle AS statut_libelle, s.couleur AS statut_couleur, s.est_final";

    // Pour les listes : nombre de véhicules et leurs immatriculations ("1001 TBA, 1005 TBE")
    private $resumeVehicules = "(SELECT COUNT(*) FROM ligne_reservation l WHERE l.id_reservation = r.id_reservation) AS nb_vehicules,
                                (SELECT GROUP_CONCAT(v.immatriculation, ', ') FROM ligne_reservation l
                                 JOIN vehicule v ON v.id_vehicule = l.id_vehicule
                                 WHERE l.id_reservation = r.id_reservation) AS vehicules";

    public function __construct($db) {
        $this->db = $db;
    }

    /*
     * DÉTECTION DE CONFLIT (pour UN véhicule)
     * Deux périodes [debut1, fin1] et [debut2, fin2] se chevauchent si :
     *     debut1 < fin2  ET  debut2 < fin1
     * On cherche les autres réservations qui contiennent ce véhicule sur une période qui chevauche.
     * On ignore les réservations annulées ou refusées, et la réservation $idIgnore (celle qu'on modifie).
     */
    public function getConflits($idVehicule, $debut, $fin, $idIgnore = 0) {
        $st = $this->db->prepare("SELECT $this->colonnes, v.immatriculation
                                  FROM ligne_reservation l
                                  JOIN reservation_voiture r ON r.id_reservation = l.id_reservation
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN vehicule v ON v.id_vehicule = l.id_vehicule
                                  WHERE l.id_vehicule = ? AND s.code NOT IN ('annulee', 'refusee')
                                  AND r.date_debut < ? AND r.date_fin > ?
                                  AND r.id_reservation <> ?
                                  ORDER BY r.date_debut");
        $st->execute([$idVehicule, $fin, $debut, $idIgnore]);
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

    public function valider($id) {
        $this->changerStatut($id, 'confirmee');
    }

    public function refuser($id) {
        $this->changerStatut($id, 'refusee');
    }

    public function annuler($id) {
        $this->changerStatut($id, 'annulee');
    }

    // ---- Création et lignes ----

    /*
     * Crée l'en-tête + une ligne par véhicule, dans une TRANSACTION :
     * si une étape échoue, rien n'est enregistré (jamais de réservation sans lignes).
     * $entete = [id_utilisateur, date_debut, date_fin, motif]
     * $vehicules = liste de véhicules (tableaux avec id_vehicule et prix_jour)
     * Renvoie l'id de la nouvelle réservation.
     */
    public function createReservation($entete, $vehicules) {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare("INSERT INTO reservation_voiture (id_utilisateur, date_debut, date_fin, motif, id_statut)
                                      VALUES (?, ?, ?, ?, (SELECT id_statut FROM statut_reservation WHERE code = 'en_attente'))");
            $st->execute($entete);
            $id = $this->db->lastInsertId();

            $nbJours = Tarif::nombreJours($entete[1], $entete[2]);
            foreach ($vehicules as $v) {
                $this->insererLigne($id, $v, $nbJours);
            }
            $this->recalculerTotal($id);
            $this->ajouterHistorique($id, 'en_attente');

            $this->db->commit();
            return $id;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // Le prix est COPIÉ dans la ligne : si le tarif du type change plus tard, la réservation garde son prix.
    private function insererLigne($idReservation, $vehicule, $nbJours) {
        $st = $this->db->prepare("INSERT INTO ligne_reservation (id_reservation, id_vehicule, prix_jour, nb_jours, sous_total)
                                  VALUES (?, ?, ?, ?, ?)");
        $st->execute([$idReservation, $vehicule['id_vehicule'], $vehicule['prix_jour'], $nbJours, $vehicule['prix_jour'] * $nbJours]);
    }

    // Ajoute un véhicule à une réservation existante, puis recalcule le total
    public function ajouterLigne($reservation, $vehicule) {
        $nbJours = Tarif::nombreJours($reservation['date_debut'], $reservation['date_fin']);
        $this->insererLigne($reservation['id_reservation'], $vehicule, $nbJours);
        $this->recalculerTotal($reservation['id_reservation']);
    }

    // Retire une ligne, puis recalcule le total
    public function retirerLigne($idLigne, $idReservation) {
        $st = $this->db->prepare("DELETE FROM ligne_reservation WHERE id_ligne = ? AND id_reservation = ?");
        $st->execute([$idLigne, $idReservation]);
        $this->recalculerTotal($idReservation);
    }

    // TOTAL RECALCULÉ : toujours depuis la base (jamais depuis ce qu'envoie le navigateur)
    public function recalculerTotal($idReservation) {
        $st = $this->db->prepare("UPDATE reservation_voiture
                                  SET total = (SELECT COALESCE(SUM(sous_total), 0) FROM ligne_reservation WHERE id_reservation = ?),
                                      date_modification = datetime('now', 'localtime')
                                  WHERE id_reservation = ?");
        $st->execute([$idReservation, $idReservation]);
    }

    /*
     * Retour d'UN véhicule : on enregistre ses kilomètres.
     * Quand tous les véhicules de la réservation sont rendus, elle passe à "terminee".
     * Renvoie true si la réservation est terminée.
     */
    public function rendreLigne($ligne, $kmDepart, $kmRetour) {
        $st = $this->db->prepare("UPDATE ligne_reservation SET km_depart = ?, km_retour = ? WHERE id_ligne = ?");
        $st->execute([$kmDepart, $kmRetour, $ligne['id_ligne']]);

        $st = $this->db->prepare("SELECT COUNT(*) AS restants FROM ligne_reservation WHERE id_reservation = ? AND km_retour IS NULL");
        $st->execute([$ligne['id_reservation']]);
        if ((int) $st->fetch()['restants'] === 0) {
            $this->changerStatut($ligne['id_reservation'], 'terminee');
            return true;
        }
        return false;
    }

    // ---- Lectures ----

    public function getReservationById($id) {
        $st = $this->db->prepare("SELECT $this->colonnes, u.nom, u.prenom, u.email
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  WHERE r.id_reservation = ?");
        $st->execute([$id]);
        return $st->fetch();
    }

    // Les lignes d'une réservation, avec les infos du véhicule
    public function getLignes($idReservation) {
        $st = $this->db->prepare("SELECT l.*, v.immatriculation, v.marque, v.modele, v.kilometrage, t.nom_type
                                  FROM ligne_reservation l
                                  JOIN vehicule v ON v.id_vehicule = l.id_vehicule
                                  JOIN type_vehicule t ON t.id_type = v.id_type
                                  WHERE l.id_reservation = ?
                                  ORDER BY l.id_ligne");
        $st->execute([$idReservation]);
        return $st->fetchAll();
    }

    public function getLigneById($idLigne) {
        $st = $this->db->prepare("SELECT * FROM ligne_reservation WHERE id_ligne = ?");
        $st->execute([$idLigne]);
        return $st->fetch();
    }

    // Réservations d'un utilisateur
    public function getReservationsByUser($idUtilisateur) {
        $st = $this->db->prepare("SELECT $this->colonnes, $this->resumeVehicules
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE r.id_utilisateur = ?
                                  ORDER BY r.date_debut DESC");
        $st->execute([$idUtilisateur]);
        return $st->fetchAll();
    }

    // Toutes les réservations (gestionnaire / admin)
    public function getAllReservations() {
        $st = $this->db->prepare("SELECT $this->colonnes, $this->resumeVehicules, u.nom, u.prenom
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  ORDER BY r.date_debut DESC");
        $st->execute();
        return $st->fetchAll();
    }

    // Réservations à venir ou en cours d'un véhicule (fiche véhicule)
    public function getReservationsAVenir($idVehicule) {
        $st = $this->db->prepare("SELECT $this->colonnes, u.nom, u.prenom, l.prix_jour
                                  FROM ligne_reservation l
                                  JOIN reservation_voiture r ON r.id_reservation = l.id_reservation
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  WHERE l.id_vehicule = ? AND s.code IN ('en_attente', 'confirmee')
                                  AND l.km_retour IS NULL AND r.date_fin > datetime('now', 'localtime')
                                  ORDER BY r.date_debut");
        $st->execute([$idVehicule]);
        return $st->fetchAll();
    }

    // Historique d'un véhicule (passées, annulées, refusées ou terminées)
    public function getHistorique($idVehicule) {
        $st = $this->db->prepare("SELECT $this->colonnes, u.nom, u.prenom, l.km_depart, l.km_retour
                                  FROM ligne_reservation l
                                  JOIN reservation_voiture r ON r.id_reservation = l.id_reservation
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  WHERE l.id_vehicule = ?
                                  AND (s.code NOT IN ('en_attente', 'confirmee') OR l.km_retour IS NOT NULL
                                       OR r.date_fin <= datetime('now', 'localtime'))
                                  ORDER BY r.date_debut DESC");
        $st->execute([$idVehicule]);
        return $st->fetchAll();
    }

    // Réservations d'un mois (calendrier) : une ligne par véhicule réservé
    public function getReservationsEntre($debut, $fin) {
        $st = $this->db->prepare("SELECT $this->colonnes, v.immatriculation, u.nom, u.prenom
                                  FROM ligne_reservation l
                                  JOIN reservation_voiture r ON r.id_reservation = l.id_reservation
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN vehicule v ON v.id_vehicule = l.id_vehicule
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  WHERE s.code NOT IN ('annulee', 'refusee') AND r.date_debut < ? AND r.date_fin > ?
                                  ORDER BY r.date_debut, v.immatriculation");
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

    // ---- Tableau de bord ----

    // Véhicules pas encore rendus alors que la réservation est finie (une ligne par véhicule)
    public function getEnRetard() {
        $st = $this->db->prepare("SELECT $this->colonnes, l.id_vehicule, v.immatriculation, v.marque, v.modele, u.nom, u.prenom
                                  FROM ligne_reservation l
                                  JOIN reservation_voiture r ON r.id_reservation = l.id_reservation
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN vehicule v ON v.id_vehicule = l.id_vehicule
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  WHERE s.code = 'confirmee' AND l.km_retour IS NULL
                                  AND r.date_fin < datetime('now', 'localtime')
                                  ORDER BY r.date_fin");
        $st->execute();
        return $st->fetchAll();
    }

    public function compterPeriodes($debut, $fin) {
        $st = $this->db->prepare("SELECT COUNT(*) AS total
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE s.code NOT IN ('annulee', 'refusee') AND r.date_debut < ? AND r.date_fin > ?");
        $st->execute([$fin, $debut]);
        return (int) $st->fetch()['total'];
    }

    public function getReservationsParJour($debut, $fin) {
        $st = $this->db->prepare("SELECT date(r.date_debut) AS jour, COUNT(*) AS total
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE s.code NOT IN ('annulee', 'refusee') AND r.date_debut < ? AND r.date_fin > ?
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
    public function compterEnAttente() {
        $st = $this->db->prepare("SELECT COUNT(*) AS total
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE s.code = 'en_attente'");
        $st->execute();
        return (int) $st->fetch()['total'];
    }

    // Chiffre d'affaires : somme des totaux des réservations confirmées ou terminées démarrant sur la période
    public function chiffreAffaires($debut, $fin) {
        $st = $this->db->prepare("SELECT COALESCE(SUM(r.total), 0) AS total
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE s.code IN ('confirmee', 'terminee')
                                  AND r.date_debut >= ? AND r.date_debut < ?");
        $st->execute([$debut, $fin]);
        return (int) $st->fetch()['total'];
    }
}
