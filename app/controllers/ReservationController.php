<?php
namespace app\controllers;

use app\models\ReservationModel;
use app\models\VehiculeModel;
use app\utils\Auth;
use DateTime;
use Flight;

class ReservationController {

    public function formulaire() {
        Auth::exiger();
        $query = Flight::request()->query;
        // Valeurs par défaut : demain de 8h à 17h (ou le jour cliqué dans le calendrier)
        $jour = $query->jour ?? date('Y-m-d', strtotime('+1 day'));
        $saisie = [
            'id_vehicule' => $query->vehicule ?? '',
            'date_debut'  => $jour . 'T08:00',
            'date_fin'    => $jour . 'T17:00',
            'motif'       => '',
        ];
        $this->afficherFormulaire($saisie, [], []);
    }

    /*
     * Création d'une réservation avec validation et
     * DÉTECTION DE CONFLIT DE DATES CÔTÉ SERVEUR
     */
    public function creer() {
        $user = Auth::exiger();
        $data = Flight::request()->data;
        $saisie = [
            'id_vehicule' => $data->id_vehicule ?? '',
            'date_debut'  => $data->date_debut ?? '',
            'date_fin'    => $data->date_fin ?? '',
            'motif'       => trim($data->motif ?? ''),
        ];

        $vehiculeModel = new VehiculeModel(Flight::db());
        $reservationModel = new ReservationModel(Flight::db());
        $erreurs = [];

        // 1. Le véhicule existe et est disponible
        $vehicule = $vehiculeModel->getVehiculeById($saisie['id_vehicule']);
        if (!$vehicule) {
            $erreurs['id_vehicule'] = 'Choisissez un véhicule';
        } elseif ($vehicule['statut'] !== 'disponible') {
            $erreurs['id_vehicule'] = 'Ce véhicule est en maintenance';
        }

        // 2. Les dates sont valides
        $debut = DateTime::createFromFormat('Y-m-d\TH:i', $saisie['date_debut']);
        $fin = DateTime::createFromFormat('Y-m-d\TH:i', $saisie['date_fin']);
        if (!$debut) {
            $erreurs['date_debut'] = 'Date de début invalide';
        } elseif ($debut < new DateTime()) {
            $erreurs['date_debut'] = 'La date de début est déjà passée';
        }
        if (!$fin) {
            $erreurs['date_fin'] = 'Date de fin invalide';
        } elseif ($debut && $fin <= $debut) {
            $erreurs['date_fin'] = 'La date de fin doit être après la date de début';
        }

        // 3. Le motif est rempli
        if (strlen($saisie['motif']) < 3) {
            $erreurs['motif'] = 'Indiquez le motif (3 caractères minimum)';
        }

        if (!empty($erreurs)) {
            $this->afficherFormulaire($saisie, $erreurs, []);
            return;
        }

        // 4. Conflit : le véhicule est-il déjà réservé sur ce créneau ?
        $debutSql = $debut->format('Y-m-d H:i:s');
        $finSql = $fin->format('Y-m-d H:i:s');
        $conflits = $reservationModel->getConflits($vehicule['id_vehicule'], $debutSql, $finSql);
        if (!empty($conflits)) {
            $this->afficherFormulaire($saisie, [], $conflits);
            return;
        }

        // L'utilisateur vient du jeton, jamais du formulaire
        $reservationModel->createReservation([$vehicule['id_vehicule'], $user['id_utilisateur'], $debutSql, $finSql, $saisie['motif']]);
        Flight::redirect('/mes-reservations?msg=Demande envoyée, en attente de validation du gestionnaire');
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

    // Toutes les réservations (gestionnaire / admin)
    public function toutesReservations() {
        Auth::exiger(['gestionnaire', 'admin']);
        $reservationModel = new ReservationModel(Flight::db());
        Flight::render('Modal', [
            'page'         => 'ToutesReservations',
            'reservations' => $reservationModel->getAllReservations(),
            'filAriane'    => [['label' => 'Toutes les réservations']],
        ]);
    }

    //gestionnaire accepte la demande

    public function valider($id) {
        Auth::exiger(['gestionnaire']);
        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $reservationModel->getReservationById($id);

        if(!$reservation) {
            Flight::notFound();
            return;
        }
        if($reservation['statut'] !== 'en_attente') {
            Flight::redirect('/reservations?erreur=Cette demande a déja été traité');
            return;
        }

        if(strtotime($reservation['date_debut']) <= time()) {
            Flight::redirect('/reservation?erreur=La date de début est passée , la demande ne peut plus être validée');
            return;
        }

        $reservationModel->valider($id);
        Flight::redirect('/reservations?msg=éservation validée');
    }

    // gestionnaire refuse la demande
    public function refuser($id) {
        Auth::exiger(['gestionnaire']);
        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $reservationModel->getReservationById($id);

        if(!$reservation) {
            Flight::notFound();
            return;
        }
        if($reservation['statut'] !== 'en_attente') {
            Flight::redirect('/reservations?erreur=Cette demande a déja été traité');
            return;
        }

        $reservationModel->refuser($id);
        Flight::redirect('/reservations?msg=Réservation refusée');
    }

    // Après une action, on revient sur la liste d'origine (adresse autorisée)
    private function urlRetour() {
        $retour = Flight::request()->data->retour ?? '';
        return $retour === '/reservations' ? '/reservations' : '/mes-reservations';
    }

    public function annuler($id) {
        $user = Auth::exiger();
        $retour = $this->urlRetour();
        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $reservationModel->getReservationById($id);

        if (!$reservation) {
            Flight::notFound();
            return;
        }
        // On ne peut annuler que SES réservations (sauf gestionnaire / admin)
        $estProprietaire = $reservation['id_utilisateur'] == $user['id_utilisateur'];
        if (!$estProprietaire && $user['role'] === 'employe') {
            Flight::halt(403, Flight::view()->fetch('Modal', ['page' => '403']));
            return;
        }
        if (!in_array($reservation['statut'], ['en_attente', 'confirmee'])) {
            Flight::redirect($retour . '?erreur=Cette réservation ne peut plus être annulée');
            return;
        }
        $reservationModel->annuler($id);
        Flight::redirect($retour . '?msg=Réservation annulée');
    }

    // Retour du véhicule : on saisit le kilométrage
    public function terminer($id) {
        $user = Auth::exiger();
        $retour = $this->urlRetour();
        $reservationModel = new ReservationModel(Flight::db());
        $vehiculeModel = new VehiculeModel(Flight::db());
        $reservation = $reservationModel->getReservationById($id);

        if (!$reservation) {
            Flight::notFound();
            return;
        }
        if ($reservation['id_utilisateur'] != $user['id_utilisateur'] && $user['role'] === 'employe') {
            Flight::halt(403, Flight::view()->fetch('Modal', ['page' => '403']));
            return;
        }
        $vehicule = $vehiculeModel->getVehiculeById($reservation['id_vehicule']);
        $kmRetour = Flight::request()->data->km_retour ?? '';

        if ($reservation['statut'] !== 'confirmee') {
            Flight::redirect($retour . '?erreur=Cette réservation est déjà clôturée');
            return;
        }
        if (!ctype_digit((string) $kmRetour) || $kmRetour < $vehicule['kilometrage']) {
            Flight::redirect($retour . '?erreur=Le kilométrage doit être supérieur ou égal à ' . $vehicule['kilometrage'] . ' km');
            return;
        }

        $reservationModel->terminer([$vehicule['kilometrage'], $kmRetour, $id]);
        $vehiculeModel->updateKilometrage($vehicule['id_vehicule'], $kmRetour);
        $vehiculeModel->addHistoriqueKm([$vehicule['id_vehicule'], $kmRetour, $id]);
        Flight::redirect($retour . '?msg=Véhicule rendu, merci');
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
