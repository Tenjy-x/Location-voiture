<?php
namespace app\models;

use app\utils\Tarif;

// Une réservation = une commande. Ses lignes (ligne_reservation) = les véhicules réservés.
class ReservationModel {
    private $db;

    // On renomme s.code en "statut" pour pouvoir écrire $r['statut'] === 'confirmee'
    private $colonnes = "r.*, s.code AS statut, s.libelle AS statut_libelle, s.couleur AS statut_couleur, s.est_final";

    // Pour les listes : le nombre de véhicules et leurs immatriculations
    private $resumeVehicules = "(SELECT COUNT(*) FROM ligne_reservation l WHERE l.id_reservation = r.id_reservation) AS nb_vehicules,
                                (SELECT GROUP_CONCAT(v.immatriculation, ', ') FROM ligne_reservation l
                                 JOIN vehicule v ON v.id_vehicule = l.id_vehicule
                                 WHERE l.id_reservation = r.id_reservation) AS vehicules";

    public function __construct($db) {
        $this->db = $db;
    }

    // Deux périodes se chevauchent si debut1 < fin2 et debut2 < fin1.
    // On ne compte pas les réservations annulées ou refusées.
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

    // Passages de statut autorisés. Terminée, annulée et refusée sont finales.
    const TRANSITIONS = [
        'en_attente' => ['confirmee', 'refusee', 'annulee'],
        'confirmee'  => ['terminee', 'annulee'],
        'terminee'   => [],
        'annulee'    => [],
        'refusee'    => [],
    ];

    public static function transitionAutorisee($ancien, $nouveau) {
        return in_array($nouveau, self::TRANSITIONS[$ancien] ?? []);
    }

    // On utilise le code du statut ('confirmee'...), jamais son id. $ancien vaut null à la création.
    private function ajouterHistorique($idReservation, $ancien, $nouveau, $idUtilisateur) {
        $st = $this->db->prepare("INSERT INTO historique_statut (id_reservation, id_statut_ancien, id_statut, id_utilisateur)
                                  VALUES (?, (SELECT id_statut FROM statut_reservation WHERE code = ?),
                                          (SELECT id_statut FROM statut_reservation WHERE code = ?), ?)");
        $st->execute([$idReservation, $ancien, $nouveau, $idUtilisateur]);
    }

    // Tout changement de statut passe par ici : on vérifie la transition, puis on note l'historique
    private function changerStatut($idReservation, $nouveau, $idUtilisateur) {
        $ancien = $this->getReservationById($idReservation)['statut'];
        if (!self::transitionAutorisee($ancien, $nouveau)) {
            throw new \RuntimeException("Passage de '$ancien' à '$nouveau' interdit");
        }
        $st = $this->db->prepare("UPDATE reservation_voiture
                                  SET id_statut = (SELECT id_statut FROM statut_reservation WHERE code = ?),
                                      date_modification = datetime('now', 'localtime')
                                  WHERE id_reservation = ?");
        $st->execute([$nouveau, $idReservation]);
        $this->ajouterHistorique($idReservation, $ancien, $nouveau, $idUtilisateur);
    }

    public function valider($id, $idUtilisateur) {
        $this->changerStatut($id, 'confirmee', $idUtilisateur);
    }

    public function refuser($id, $idUtilisateur) {
        $this->changerStatut($id, 'refusee', $idUtilisateur);
    }

    public function annuler($id, $idUtilisateur) {
        $this->changerStatut($id, 'annulee', $idUtilisateur);
    }

    public function supprimer($id) {
        $st = $this->db->prepare("DELETE FROM reservation_voiture WHERE id_reservation = ?");
        $st->execute([$id]);
        return $st->rowCount() > 0;
    }

    public static function validerDonnees(array $data, string $contexte = 'create'): array
    {
        $erreurs = [];

        if ($contexte === 'create') {
            if (empty($data['id_utilisateur']) || (int) $data['id_utilisateur'] <= 0) {
                $erreurs['id_utilisateur'] = 'obligatoire';
            }
            if (empty($data['vehicules']) || !is_array($data['vehicules'])) {
                $erreurs['vehicules'] = 'au moins un véhicule attendu';
            }
        }

        if (empty($data['motif']) || strlen(trim((string) ($data['motif'] ?? ''))) < 3) {
            $erreurs['motif'] = 'obligatoire (3 caractères minimum)';
        }

        $debut = \DateTime::createFromFormat('Y-m-d H:i', $data['date_debut'] ?? '')
            ?: \DateTime::createFromFormat('Y-m-d\TH:i', $data['date_debut'] ?? '');
        $fin = \DateTime::createFromFormat('Y-m-d H:i', $data['date_fin'] ?? '')
            ?: \DateTime::createFromFormat('Y-m-d\TH:i', $data['date_fin'] ?? '');

        if (!$debut) {
            $erreurs['date_debut'] = 'date/heure invalide';
        }
        if (!$fin) {
            $erreurs['date_fin'] = 'date/heure invalide';
        } elseif ($debut && $fin <= $debut) {
            $erreurs['date_fin'] = 'doit être après la date de début';
        }

        return $erreurs;
    }
     public function modifier($id, $debut, $fin, $motif) {
        $st = $this->db->prepare("UPDATE reservation_voiture
                                  SET date_debut = ?, date_fin = ?, motif = ?,
                                      date_modification = datetime('now', 'localtime')
                                  WHERE id_reservation = ?");
        $st->execute([$debut, $fin, $motif, $id]);
        if ($st->rowCount() === 0) {
            return false;
        }

        $nbJours = Tarif::nombreJours($debut, $fin);
        $st = $this->db->prepare("UPDATE ligne_reservation SET nb_jours = ?, sous_total = prix_jour * ? WHERE id_reservation = ?");
        $st->execute([$nbJours, $nbJours, $id]);

        $this->recalculerTotal($id);
        return true;
    }

    // $entete = [id_utilisateur, date_debut, date_fin, motif]
    // Transaction : si une ligne échoue, on annule tout
    public function createReservation($entete, $vehicules, $cleEnvoi = null) {
        $this->db->beginTransaction();
        try {
            $st = $this->db->prepare("INSERT INTO reservation_voiture (id_utilisateur, date_debut, date_fin, motif, cle_envoi, id_statut)
                                      VALUES (?, ?, ?, ?, ?, (SELECT id_statut FROM statut_reservation WHERE code = 'en_attente'))");
            $st->execute(array_merge($entete, [$cleEnvoi]));
            $id = $this->db->lastInsertId();

            $nbJours = Tarif::nombreJours($entete[1], $entete[2]);
            foreach ($vehicules as $v) {
                $this->insererLigne($id, $v, $nbJours);
            }
            $this->recalculerTotal($id);
            $this->ajouterHistorique($id, null, 'en_attente', $entete[0]);

            $this->db->commit();
            return $id;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // On copie le prix dans la ligne pour que la réservation garde son prix si le tarif change
    private function insererLigne($idReservation, $vehicule, $nbJours) {
        $st = $this->db->prepare("INSERT INTO ligne_reservation (id_reservation, id_vehicule, prix_jour, nb_jours, sous_total)
                                  VALUES (?, ?, ?, ?, ?)");
        $st->execute([$idReservation, $vehicule['id_vehicule'], $vehicule['prix_jour'], $nbJours, $vehicule['prix_jour'] * $nbJours]);
    }

    public function ajouterLigne($reservation, $vehicule) {
        $nbJours = Tarif::nombreJours($reservation['date_debut'], $reservation['date_fin']);
        $this->insererLigne($reservation['id_reservation'], $vehicule, $nbJours);
        $this->recalculerTotal($reservation['id_reservation']);
    }

    public function retirerLigne($idLigne, $idReservation) {
        $st = $this->db->prepare("DELETE FROM ligne_reservation WHERE id_ligne = ? AND id_reservation = ?");
        $st->execute([$idLigne, $idReservation]);
        $this->recalculerTotal($idReservation);
    }

    // Total = somme des lignes, calculé depuis la base
    public function recalculerTotal($idReservation) {
        $st = $this->db->prepare("UPDATE reservation_voiture
                                  SET total = (SELECT COALESCE(SUM(sous_total), 0) FROM ligne_reservation WHERE id_reservation = ?),
                                      date_modification = datetime('now', 'localtime')
                                  WHERE id_reservation = ?");
        $st->execute([$idReservation, $idReservation]);
    }

    // Quand tous les véhicules sont rendus, la réservation passe à "terminee"
    public function rendreLigne($ligne, $kmDepart, $kmRetour, $idUtilisateur) {
        $st = $this->db->prepare("UPDATE ligne_reservation SET km_depart = ?, km_retour = ? WHERE id_ligne = ?");
        $st->execute([$kmDepart, $kmRetour, $ligne['id_ligne']]);

        $st = $this->db->prepare("SELECT COUNT(*) AS restants FROM ligne_reservation WHERE id_reservation = ? AND km_retour IS NULL");
        $st->execute([$ligne['id_reservation']]);
        if ((int) $st->fetch()['restants'] === 0) {
            $this->changerStatut($ligne['id_reservation'], 'terminee', $idUtilisateur);
            return true;
        }
        return false;
    }

    public function getReservationById($id) {
        $st = $this->db->prepare("SELECT $this->colonnes, u.nom, u.prenom, u.email
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  WHERE r.id_reservation = ?");
        $st->execute([$id]);
        return $st->fetch();
    }

    // Demande déjà reçue avec cette clé ? (cas d'un nouvel essai après une coupure)
    public function getIdParCleEnvoi($idUtilisateur, $cleEnvoi) {
        $st = $this->db->prepare("SELECT id_reservation FROM reservation_voiture WHERE id_utilisateur = ? AND cle_envoi = ?");
        $st->execute([$idUtilisateur, $cleEnvoi]);
        $ligne = $st->fetch();
        return $ligne ? $ligne['id_reservation'] : null;
    }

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

    public  function getReservationsByUser($idUtilisateur) {
        $st = $this->db->prepare("SELECT $this->colonnes, $this->resumeVehicules
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE r.id_utilisateur = ?
                                  ORDER BY r.date_debut DESC");
        $st->execute([$idUtilisateur]);
        return $st->fetchAll();
    }

    public function getAllReservations($retardSeulement = false, $statut = null, $limite = null, $decalage = 0) {   
        $conditions = [];   // les morceaux du WHERE
        $params = [];       // les valeurs des ?
        if ($retardSeulement) {
            $conditions[] = "s.code = 'confirmee' AND r.date_fin < datetime('now', 'localtime')
                        AND EXISTS (SELECT 1 FROM ligne_reservation lr
                                    WHERE lr.id_reservation = r.id_reservation AND lr.km_retour IS NULL)";
        }
        if ($statut !== null) {
            $conditions[] = "s.code = ?";
            $params[] = $statut;
        }

        $where = '';
        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        $pagination = '';
        if ($limite !== null) {
            $pagination = 'LIMIT ' . (int) $limite . ' OFFSET ' . (int) $decalage;
        }
        $st = $this->db->prepare("SELECT $this->colonnes, $this->resumeVehicules, u.nom, u.prenom
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                                  $where
                                  ORDER BY r.date_debut DESC
                                  $pagination");
        $st->execute($params);
        return $st->fetchAll();
    }

    // Liste des statuts (code + libellé), pour le filtre
    public function getStatuts() {
        return $this->db->query("SELECT code, libelle FROM statut_reservation ORDER BY id_statut")->fetchAll();
    }

    // Nombre total de réservations (avec le même filtre de statut), pour la pagination
    public function compterToutes($statut = null) {
        $sql = "SELECT COUNT(*) FROM reservation_voiture r
                JOIN statut_reservation s ON s.id_statut = r.id_statut";
        $params = [];
        if ($statut !== null) {
            $sql .= " WHERE s.code = ?";
            $params[] = $statut;
        }
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return (int) $st->fetchColumn();
    }

    // Pour la fiche véhicule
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

    // Pour le calendrier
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

    public function getHistoriqueStatut($idReservation) {
        $st = $this->db->prepare("SELECT h.date_changement, s.code, s.libelle, s.couleur,
                                         a.libelle AS ancien_libelle, a.couleur AS ancien_couleur,
                                         u.prenom, u.nom, u.role
                                  FROM historique_statut h
                                  JOIN statut_reservation s ON s.id_statut = h.id_statut
                                  LEFT JOIN statut_reservation a ON a.id_statut = h.id_statut_ancien
                                  LEFT JOIN utilisateur u ON u.id_utilisateur = h.id_utilisateur
                                  WHERE h.id_reservation = ?
                                  ORDER BY h.date_changement, h.id_historique");
        $st->execute([$idReservation]);
        return $st->fetchAll();
    }

    // Véhicules pas encore rendus alors que la réservation est finie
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

    public function compterEnRetard() {
        $st = $this->db->prepare("SELECT COUNT(*) AS total
                                  FROM ligne_reservation l
                                  JOIN reservation_voiture r ON r.id_reservation = l.id_reservation
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE s.code = 'confirmee' AND l.km_retour IS NULL
                                  AND r.date_fin < datetime('now', 'localtime')");
        $st->execute();
        return (int) $st->fetch()['total'];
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

    public function compterEnAttente() {
        $st = $this->db->prepare("SELECT COUNT(*) AS total
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE s.code = 'en_attente'");
        $st->execute();
        return (int) $st->fetch()['total'];
    }

    public function chiffreAffaires($debut, $fin) {
        $st = $this->db->prepare("SELECT COALESCE(SUM(r.total), 0) AS total
                                  FROM reservation_voiture r
                                  JOIN statut_reservation s ON s.id_statut = r.id_statut
                                  WHERE s.code IN ('confirmee', 'terminee')
                                  AND r.date_debut >= ? AND r.date_debut < ?");
        $st->execute([$debut, $fin]);
        return (int) $st->fetch()['total'];
    }


//     public static function validerDonnees(array $data, string $context = 'create'): array{
//         $erreurs = [];
//         if ($context === 'create') {
//             if (empty($data['id_utilisateur']) || (int) $data['id_utilisateur'] <= 0 ) {
//                 $erreurs['id_utilisateur'] = 'obligatoire';
//             }
//             if (ampty($data['vehicules']) || !is_array($data['vahicules'])) {
//                 $erreurs['vehicules'] = 'au moins un vehicule attendu';
//             }
//         }
//         if (empty($data['motif']) || strlen(trim((string) $data['motif'])) < 3) {
//             $erreurs['motif'] = 'obligatoire (3 caracteres minimum)';
//         }

//         $debut = \DateTime::createFromFormat('Y-m-d H:i', $data['date_debut'] ?? '') ?: \DateTime::createFromFormat('Y-m-d\ TH:i', $data['date_debut'] ?? '');
//         $fin = \DateTime::createFromFormat('Y-m-d H:i', $data['date_fin'] ?? '') ?: \DateTime::createFromFormat('Y-m-d\TH:i', $data['date_fin'] ?? '');

//         if (!$debut) {
//             $erreurs['date_debut'] = 'date/heure invalide';
//         }
//         if (!$fin) {
//             $erreurs['date_fin'] = 'date/heure invalide';
//         }elseif (!$debut && $fin <= $debut){
//             $erreurs['date_fin'] = 'doit etre apres la date debut';
//         }
//         return $erreurs;
//     }
}