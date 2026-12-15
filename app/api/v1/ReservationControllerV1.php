<?php
namespace app\api\v1;

use app\models\ReservationModel;
use app\api\Reponse;
use Flight;
class ReservationControllerV1
{
    public static function lister(): void
    {
        $reservationModel = new ReservationModel(Flight::db());
        $liste = $reservationModel->getAllReservations();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {

        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $reservationModel->getReservationById($id);
        if (! $reservation) {
            Reponse::erreur('Reservation introuvable', 404);
            return;
        }else{
            Reponse::ok($reservation, 200);
            return;
        }
        //Flight::json($reservation);
    }
}