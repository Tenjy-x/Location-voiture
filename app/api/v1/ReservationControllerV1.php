<?php
namespace app\api\v1;

use app\models\ReservationModel;
use app\api\Reponse;
use app\models\VehiculeModel;

use DateTime;
use Flight;
class ReservationControllerV1
{
    public static function lister(): void
    {
        $reservationModel = new ReservationModel(Flight::db());
        $liste = $reservationModel->getAllReservations();
        Flight::json(array_map([ReservationPresenterV1::class, 'presenter'], $liste));
    }

    public static function lire(int $id): void
    {

        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $reservationModel->getReservationById($id);
        if (! $reservation) {
            Reponse::erreur('Reservation introuvable', 404);
            return;
        }else{
            Reponse::ok(ReservationPresenterV1::presenter($reservation), 200);
            return;
        }
        //Flight::json($reservation);
    }

    // public static function creer() {
    //     $data = json_decode(Flight::request()->getBody(), true);
    //     if (!is_array($data)) {
    //         Reponse::erreur('Corps JSON invalide', 400);
    //         return;
    //         }

    //     $reservationModel = new ReservationModel(Flight::db());
    //     $id = $reservationModel->createReservation($data);
    //     Flight::response()->header('Location', "/api/v1/commandes/$id");
    // }
        public static function creer() {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }
        // if (empty($data['id_utilisateur']) || empty($data['motif']) || empty($data['vehicules'])) {
        //     Reponse::erreur('id_utilisateur, motif et vehicules sont obligatoires', 400);
        //     return;
        // }
        $erreurs = ReservationModel::validerDonnees($data, 'create');
        if (!empty($erreurs)) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
            return;
        }

        $debut = DateTime::createFromFormat('Y-m-d H:i', $data['date_debut'] ?? '');
        $fin = DateTime::createFromFormat('Y-m-d H:i', $data['date_fin'] ?? '');
        // if (!$debut || !$fin || $fin <= $debut) {
        //     Reponse::erreur('Dates invalides', 400);
        //     return;
        // }
        $debut = $debut->format('Y-m-d H:i:s');
        $fin = $fin->format('Y-m-d H:i:s');

        $vehiculeModel = new VehiculeModel(Flight::db());
        $reservationModel = new ReservationModel(Flight::db());

        // On prend chaque véhicule dans la base (il faut son prix)
        $vehicules = [];
        foreach ($data['vehicules'] as $idVehicule) {
            $vehicule = $vehiculeModel->getVehiculeById($idVehicule);
            if (!$vehicule || $reservationModel->getConflits($idVehicule, $debut, $fin)) {
                Reponse::erreur("Véhicule $idVehicule non disponible", 400);
                return;
            }
            $vehicules[] = $vehicule;
        }

        $id = $reservationModel->createReservation([$data['id_utilisateur'], $debut, $fin, $data['motif']], $vehicules);

        Flight::response()->header('Location', "/api/v1/reservations/$id");
        Reponse::ok($reservationModel->getReservationById($id), 201);
    }

        public static function modifier(int $id) {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }
        $erreurs = ReservationModel::validerDonnees($data, 'update');
        if (!empty($erreurs)) {
            $champ = array_key_first($erreurs);
            Reponse::erreur($champ . ' : ' . $erreurs[$champ], 400);
            return;
        }

        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $reservationModel->getReservationById($id);
        if (!$reservation) {
            Reponse::erreur('Reservation introuvable', 404);
            return;
        }
        // Comme sur le site : on ne modifie qu'une demande en attente
        if ($reservation['statut'] !== 'en_attente') {
            Reponse::erreur('Seule une réservation en attente peut être modifiée', 400);
            return;
        }
        // if (empty($data['motif'])) {
        //     Reponse::erreur('motif obligatoire', 400);
        //     return;
        // }

        $debut = DateTime::createFromFormat('Y-m-d H:i', $data['date_debut'] ?? '');
        $fin = DateTime::createFromFormat('Y-m-d H:i', $data['date_fin'] ?? '');
        // if (!$debut || !$fin || $fin <= $debut) {
        //     Reponse::erreur('Dates invalides', 400);
        //     return;
        // }
        $debut = $debut->format('Y-m-d H:i:s');
        $fin = $fin->format('Y-m-d H:i:s');

        // Les véhicules déjà réservés doivent rester libres sur les nouvelles dates
        foreach ($reservationModel->getLignes($id) as $ligne) {
            if ($reservationModel->getConflits($ligne['id_vehicule'], $debut, $fin, $id)) {
                Reponse::erreur('Véhicule ' . $ligne['immatriculation'] . ' non disponible sur ces dates', 400);
                return;
            }
        }

        $reservationModel->modifier($id, $debut, $fin, $data['motif']);
        Reponse::ok($reservationModel->getReservationById($id), 200);
    }

    public static function supprimer(int $id) {
            $reservationModel = new ReservationModel(Flight::db());
            if (!$reservationModel->getReservationById($id)) {
                Reponse::erreur('Reservation introuvable', 404);
                return;
            }
            $reservationModel->supprimer($id);
            Flight::halt(204);
        }
}
