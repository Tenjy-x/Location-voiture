<?php
namespace app\api\v1;

use app\models\ReservationModel;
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
        Flight::json($reservation);
        // TODO : trouver la commande, répondre 200 avec l'objet
        //        ou 404 si elle n'existe pas (voir partie 3)
    }
}