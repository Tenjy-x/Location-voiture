<?php
namespace app\controllers;

use app\models\PreferenceModel;
use app\models\ReservationModel;
use app\models\VehiculeModel;
use app\utils\Auth;
use app\utils\Mail;
use DateTime;
use Flight;

class ReservationController {

    public function formulaire() {
        Auth::exiger();
        $query = Flight::request()->query;
        // Par défaut : demain de 8h à 17h, ou le jour cliqué dans le calendrier
        $jour = $query->jour ?? date('Y-m-d', strtotime('+1 day'));
        $saisie = [
            'vehicules'  => isset($query->vehicule) ? [(int) $query->vehicule] : [],
            'date_debut' => $jour . 'T08:00',
            'date_fin'   => $jour . 'T17:00',
            'motif'      => '',
            'cle_envoi'  => bin2hex(random_bytes(16)), // une clé par formulaire affiché
        ];
        $this->afficherFormulaire($saisie, [], []);
    }

    public function creer() {
        $user = Auth::exiger();
        $data = Flight::request()->data;

        // Les cases cochées arrivent dans un tableau vehicules[]
        $ids = is_array($data->vehicules) ? $data->vehicules : [];
        $ids = array_values(array_unique(array_map('intval', $ids)));

        $saisie = [
            'vehicules'  => $ids,
            'date_debut' => $data->date_debut ?? '',
            'date_fin'   => $data->date_fin ?? '',
            'motif'      => trim($data->motif ?? ''),
            'cle_envoi'  => preg_match('/^[0-9a-f]{32}$/', $data->cle_envoi ?? '') ? $data->cle_envoi : bin2hex(random_bytes(16)),
        ];

        $vehiculeModel = new VehiculeModel(Flight::db());
        $reservationModel = new ReservationModel(Flight::db());
        $erreurs = ReservationModel::validerDonnees([
            'id_utilisateur' => $user['id_utilisateur'],
            'vehicules'      => $ids,
            'date_debut'     => $saisie['date_debut'],
            'date_fin'       => $saisie['date_fin'],
            'motif'          => $saisie['motif'],
        ], 'create');

        // Même clé que tout à l'heure : la demande est déjà arrivée, on ne la recrée pas
        $dejaCree = $reservationModel->getIdParCleEnvoi($user['id_utilisateur'], $saisie['cle_envoi']);
        if ($dejaCree) {
            Flight::redirect('/reservations/' . $dejaCree . '?msg=Votre demande avait déjà été enregistrée');
            return;
        }

        $vehicules = [];
        // if (empty($ids)) {
        //     $erreurs['vehicules'] = 'Choisissez au moins un véhicule';
        // }
        foreach ($ids as $idVehicule) {
            $vehicule = $vehiculeModel->getVehiculeById($idVehicule);
            if (!$vehicule) {
                $erreurs['vehicules'] = 'Un des véhicules choisis n\'existe pas';
            } elseif ($vehicule['statut'] !== 'disponible') {
                $erreurs['vehicules'] = 'Le véhicule ' . $vehicule['immatriculation'] . ' est en maintenance';
            } else {
                $vehicules[] = $vehicule;
            }
        }

        $debut = DateTime::createFromFormat('Y-m-d\TH:i', $saisie['date_debut']);
        $fin = DateTime::createFromFormat('Y-m-d\TH:i', $saisie['date_fin']);
        // if (!$debut) {
        //     $erreurs['date_debut'] = 'Date de début invalide';
        // } elseif ($debut < new DateTime()) {
        if ($debut && $debut < new DateTime()) {
            $erreurs['date_debut'] = 'La date de début est déjà passée';
        }
        // if (!$fin) {
        //     $erreurs['date_fin'] = 'Date de fin invalide';
        // } elseif ($debut && $fin <= $debut) {
        //     $erreurs['date_fin'] = 'La date de fin doit être après la date de début';
        // }

        // if (strlen($saisie['motif']) < 3) {
        //     $erreurs['motif'] = 'Indiquez le motif (3 caractères minimum)';
        // }

        if (!empty($erreurs)) {
            $this->afficherFormulaire($saisie, $erreurs, []);
            return;
        }

        // Chaque véhicule doit être libre sur ce créneau
        $debutSql = $debut->format('Y-m-d H:i:s');
        $finSql = $fin->format('Y-m-d H:i:s');
        $conflits = [];
        foreach ($vehicules as $vehicule) {
            $conflits = array_merge($conflits, $reservationModel->getConflits($vehicule['id_vehicule'], $debutSql, $finSql));
        }
        if (!empty($conflits)) {
            $this->afficherFormulaire($saisie, [], $conflits);
            return;
        }

        // L'utilisateur et les prix viennent du serveur, pas du formulaire
        $id = $reservationModel->createReservation([$user['id_utilisateur'], $debutSql, $finSql, $saisie['motif']], $vehicules, $saisie['cle_envoi']);
        Flight::redirect('/reservations/' . $id . '?msg=Demande envoyée, en attente de validation du gestionnaire');
    }

    public function detail($id) {
        $user = Auth::exiger();
        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $this->chargerReservation($reservationModel, $id, $user);
        if (!$reservation) {
            return;
        }
        $lignes = $reservationModel->getLignes($id);

        // Véhicules disponibles qui ne sont pas déjà dans la réservation
        $ajoutables = [];
        if ($this->estModifiable($reservation)) {
            $dejaPris = array_column($lignes, 'id_vehicule');
            $vehiculeModel = new VehiculeModel(Flight::db());
            foreach ($vehiculeModel->getVehiculesDisponibles() as $v) {
                if (!in_array($v['id_vehicule'], $dejaPris)) {
                    $ajoutables[] = $v;
                }
            }
        }

        $estGestion = in_array($user['role'], ['gestionnaire', 'admin']);
        Flight::render('Modal', [
            'page'        => 'ReservationDetail',
            'reservation' => $reservation,
            'lignes'      => $lignes,
            'ajoutables'  => $ajoutables,
            'modifiable'  => $this->estModifiable($reservation),
            'historique'  => $reservationModel->getHistoriqueStatut($id),
            'filAriane'   => [
                $estGestion
                    ? ['label' => 'Toutes les réservations', 'url' => '/reservations']
                    : ['label' => 'Mes réservations', 'url' => '/mes-reservations'],
                ['label' => 'Réservation n°' . $id],
            ],
        ]);
    }

    public function ajouterVehicule($id) {
        $user = Auth::exiger();
        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $this->chargerReservation($reservationModel, $id, $user);
        if (!$reservation) {
            return;
        }
        $url = '/reservations/' . $id;
        if (!$this->estModifiable($reservation)) {
            Flight::redirect($url . '?erreur=Cette réservation ne peut plus être modifiée');
            return;
        }

        $vehiculeModel = new VehiculeModel(Flight::db());
        $vehicule = $vehiculeModel->getVehiculeById(Flight::request()->data->id_vehicule ?? 0);
        if (!$vehicule || $vehicule['statut'] !== 'disponible') {
            Flight::redirect($url . '?erreur=Choisissez un véhicule disponible');
            return;
        }
        if (in_array($vehicule['id_vehicule'], array_column($reservationModel->getLignes($id), 'id_vehicule'))) {
            Flight::redirect($url . '?erreur=Ce véhicule est déjà dans la réservation');
            return;
        }
        $conflits = $reservationModel->getConflits($vehicule['id_vehicule'], $reservation['date_debut'], $reservation['date_fin'], $id);
        if (!empty($conflits)) {
            Flight::redirect($url . '?erreur=Le véhicule ' . $vehicule['immatriculation'] . ' est déjà réservé sur cette période');
            return;
        }

        $reservationModel->ajouterLigne($reservation, $vehicule);
        Flight::redirect($url . '?msg=Véhicule ajouté, total recalculé');
    }

    public function retirerVehicule($id, $idLigne) {
        $user = Auth::exiger();
        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $this->chargerReservation($reservationModel, $id, $user);
        if (!$reservation) {
            return;
        }
        $url = '/reservations/' . $id;
        $ligne = $reservationModel->getLigneById($idLigne);
        if (!$ligne || $ligne['id_reservation'] != $id) {
            Flight::notFound();
            return;
        }
        if (!$this->estModifiable($reservation)) {
            Flight::redirect($url . '?erreur=Cette réservation ne peut plus être modifiée');
            return;
        }
        if (count($reservationModel->getLignes($id)) <= 1) {
            Flight::redirect($url . '?erreur=Une réservation doit garder au moins un véhicule : annulez-la plutôt');
            return;
        }

        $reservationModel->retirerLigne($idLigne, $id);
        Flight::redirect($url . '?msg=Véhicule retiré, total recalculé');
    }

    public function mesReservations() {
        $user = Auth::exiger();
        $reservationModel = new ReservationModel(Flight::db());
        Flight::render('Modal', [
            'page'         => 'MesReservations',
            'reservations' => $reservationModel->getReservationsByUser($user['id_utilisateur']),
            'filAriane'    => [['label' => 'Mes réservations']],
        ]);
    }

    public function toutesReservations() {
        Auth::exiger(['gestionnaire', 'admin']);
        $retardSeulement = Flight::request()->query->retard === '1';
        $reservationModel = new ReservationModel(Flight::db());

        // On ne garde le statut que s'il existe vraiment
        $statuts = $reservationModel->getStatuts();
        $statut = Flight::request()->query->statut;
        if (!in_array($statut, array_column($statuts, 'code'), true)) {
            $statut = null;
        }

        Flight::render('Modal', [
            'page'             => 'ToutesReservations',
            'reservations'     => $reservationModel->getAllReservations($retardSeulement, $statut),
            'retardSeulement'  => $retardSeulement,
            'statuts'          => $statuts,
            'statutChoisi'     => $statut,
            'filAriane'        => [['label' => 'Réservations']],
        ]);
    }

    public function valider($id) {
        $user = Auth::exiger(['gestionnaire']);
        $retour = $this->urlRetour('/reservations');
        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $reservationModel->getReservationById($id);

        if (!$reservation) {
            Flight::notFound();
            return;
        }
        if (!ReservationModel::transitionAutorisee($reservation['statut'], 'confirmee')) {
            Flight::redirect($retour . '?erreur=Cette demande a déjà été traitée');
            return;
        }
        if (strtotime($reservation['date_debut']) <= time()) {
            Flight::redirect($retour . '?erreur=La date de début est passée, la demande ne peut plus être validée');
            return;
        }
        // Un véhicule a pu passer en maintenance entre-temps
        $vehiculeModel = new VehiculeModel(Flight::db());
        foreach ($reservationModel->getLignes($id) as $ligne) {
            $vehicule = $vehiculeModel->getVehiculeById($ligne['id_vehicule']);
            if (!$vehicule || $vehicule['statut'] !== 'disponible') {
                Flight::redirect($retour . '?erreur=Le véhicule ' . $ligne['immatriculation'] . ' n\'est plus disponible');
                return;
            }
        }

        $reservationModel->valider($id, $user['id_utilisateur']);
        $this->notifier($reservation, 'validée');
        Flight::redirect($retour . '?msg=Réservation validée');
    }

    public function refuser($id) {
        $user = Auth::exiger(['gestionnaire']);
        $retour = $this->urlRetour('/reservations');
        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $reservationModel->getReservationById($id);

        if (!$reservation) {
            Flight::notFound();
            return;
        }
        if (!ReservationModel::transitionAutorisee($reservation['statut'], 'refusee')) {
            Flight::redirect($retour . '?erreur=Cette demande a déjà été traitée');
            return;
        }

        $reservationModel->refuser($id, $user['id_utilisateur']);
        $this->notifier($reservation, 'refusée');
        Flight::redirect($retour . '?msg=Réservation refusée');
    }

    // Mail au demandeur, seulement s'il a gardé les notifications
    private function notifier($reservation, $decision) {
        $preferenceModel = new PreferenceModel(Flight::db());
        if (!$preferenceModel->get($reservation['id_utilisateur'])['notifications']) {
            return;
        }
        Mail::envoyer(
            $reservation['email'],
            'Votre réservation n°' . $reservation['id_reservation'] . ' a été ' . $decision,
            "Bonjour " . $reservation['prenom'] . ",\n\n"
            . "Votre réservation du " . $reservation['date_debut'] . " au " . $reservation['date_fin'] . " a été " . $decision . ".\n"
            . "Vous pouvez désactiver ces e-mails dans Mon profil > Préférences."
        );
    }

    public function annuler($id) {
        $user = Auth::exiger();
        $retour = $this->urlRetour('/mes-reservations');
        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $this->chargerReservation($reservationModel, $id, $user);
        if (!$reservation) {
            return;
        }
        if (!ReservationModel::transitionAutorisee($reservation['statut'], 'annulee') || strtotime($reservation['date_debut']) <= time()) {
            Flight::redirect($retour . '?erreur=Cette réservation ne peut plus être annulée');
            return;
        }
        $reservationModel->annuler($id, $user['id_utilisateur']);
        Flight::redirect($retour . '?msg=Réservation annulée');
    }

    // Retour d'un véhicule : on saisit son kilométrage
    public function rendreVehicule($id, $idLigne) {
        $user = Auth::exiger();
        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $this->chargerReservation($reservationModel, $id, $user);
        if (!$reservation) {
            return;
        }
        $url = '/reservations/' . $id;
        $ligne = $reservationModel->getLigneById($idLigne);
        if (!$ligne || $ligne['id_reservation'] != $id) {
            Flight::notFound();
            return;
        }
        if ($reservation['statut'] !== 'confirmee' || strtotime($reservation['date_debut']) > time()) {
            Flight::redirect($url . '?erreur=Ce véhicule ne peut pas être rendu maintenant');
            return;
        }
        if ($ligne['km_retour'] !== null) {
            Flight::redirect($url . '?erreur=Ce véhicule a déjà été rendu');
            return;
        }

        $vehiculeModel = new VehiculeModel(Flight::db());
        $vehicule = $vehiculeModel->getVehiculeById($ligne['id_vehicule']);
        $kmRetour = Flight::request()->data->km_retour ?? '';
        if (!ctype_digit((string) $kmRetour) || $kmRetour < $vehicule['kilometrage']) {
            Flight::redirect($url . '?erreur=Le kilométrage de ' . $vehicule['immatriculation'] . ' doit être supérieur ou égal à ' . $vehicule['kilometrage'] . ' km');
            return;
        }

        $terminee = $reservationModel->rendreLigne($ligne, $vehicule['kilometrage'], $kmRetour, $user['id_utilisateur']);
        $vehiculeModel->updateKilometrage($vehicule['id_vehicule'], $kmRetour);
        $vehiculeModel->addHistoriqueKm([$vehicule['id_vehicule'], $kmRetour, $id]);
        Flight::redirect($url . '?msg=' . ($terminee ? 'Tous les véhicules sont rendus, réservation terminée' : 'Véhicule ' . $vehicule['immatriculation'] . ' rendu'));
    }

    // Seuls le demandeur, le gestionnaire et l'admin ont accès à la réservation
    private function chargerReservation($reservationModel, $id, $user) {
        $reservation = $reservationModel->getReservationById($id);
        if (!$reservation) {
            Flight::notFound();
            return null;
        }
        $estProprietaire = $reservation['id_utilisateur'] == $user['id_utilisateur'];
        if (!$estProprietaire && $user['role'] === 'employe') {
            Flight::halt(403, Flight::view()->fetch('Modal', ['page' => '403']));
            return null;
        }
        return $reservation;
    }

    // Modifiable tant qu'elle est en attente et pas commencée
    private function estModifiable($reservation) {
        return $reservation['statut'] === 'en_attente' && strtotime($reservation['date_debut']) > time();
    }

    // Page où revenir après l'action (seulement des adresses connues)
    private function urlRetour($defaut) {
        $retour = Flight::request()->data->retour ?? '';
        if ($retour === '/reservations' || $retour === '/mes-reservations' || preg_match('#^/reservations/\d+$#', $retour)) {
            return $retour;
        }
        return $defaut;
    }

    private function afficherFormulaire($saisie, $erreurs, $conflits) {
        $vehiculeModel = new VehiculeModel(Flight::db());
        Flight::render('Modal', [
            'page'      => 'ReservationForm',
            'vehicules' => $vehiculeModel->getVehiculesDisponibles(),
            'saisie'    => $saisie,
            'erreurs'   => $erreurs,
            'filAriane' => [
                ['label' => 'Mes réservations', 'url' => '/mes-reservations'],
                ['label' => 'Nouvelle réservation'],
            ],
            'conflits'  => $conflits,
        ]);
    }
}
