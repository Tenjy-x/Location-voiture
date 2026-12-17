<?php
namespace app\api\v2;

use app\models\ReservationModel;
use app\models\UtilisateurModel;
use app\models\VehiculeModel;
use app\api\Reponse;
use DateTime;
use Flight;

// API v2 : mêmes données et même modèle que la v1, mais nouveau format
class ReservationControllerV2
{
    // GET /api/v2/reservations?page=1&limite=10&statut=annulee
    public static function lister(): void
    {
        $reservationModel = new ReservationModel(Flight::db());

        // Paramètres de l'URL, avec des valeurs par défaut raisonnables
        $q = Flight::request()->query;
        $page     = max(1, (int) ($q['page'] ?? 1));
        $limite   = min(100, max(1, (int) ($q['limite'] ?? 10)));
        $decalage = ($page - 1) * $limite;
        $statut   = $q['statut'] ?? null;

        // Un statut inconnu est une erreur, pas une liste vide
        $codes = array_column($reservationModel->getStatuts(), 'code');
        if ($statut !== null && !in_array($statut, $codes, true)) {
            Reponse::erreurV2('VALIDATION', 'Paramètre invalide', 400, ['statut' => 'valeurs possibles : ' . implode(', ', $codes)]);
            return;
        }

        $liste = $reservationModel->getAllReservations(false, $statut, $limite, $decalage);
        $total = $reservationModel->compterToutes($statut);

        Reponse::ok([
            'data' => array_map([ReservationPresenterV2::class, 'presenter'], $liste),
            'meta' => ['page' => $page, 'limite' => $limite, 'total' => $total],
        ]);
    }

    // GET /api/v2/reservations/@id
    public static function lire(int $id): void
    {
        $reservationModel = new ReservationModel(Flight::db());
        $reservation = $reservationModel->getReservationById($id);
        if (!$reservation) {
            Reponse::erreurV2('INTROUVABLE', 'Reservation introuvable', 404);
            return;
        }
        Reponse::ok(['data' => ReservationPresenterV2::presenter($reservation)]);
    }

    // POST /api/v2/reservations
    public static function creer(): void
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurV2('JSON_INVALIDE', 'Le corps de la requête doit être du JSON', 400);
            return;
        }

        // Même règles que la v1 et le site (méthode du modèle), mais on renvoie TOUTES les erreurs
        $erreurs = ReservationModel::validerDonnees($data, 'create');
        if (!empty($erreurs)) {
            Reponse::erreurV2('VALIDATION', 'Données invalides', 400, $erreurs);
            return;
        }

        $utilisateurModel = new UtilisateurModel(Flight::db());
        if (!$utilisateurModel->findById((int) $data['id_utilisateur'])) {
            Reponse::erreurV2('VALIDATION', 'Données invalides', 400, ['id_utilisateur' => 'utilisateur introuvable']);
            return;
        }

        // Le modèle accepte "2027-01-10 08:00" et "2027-01-10T08:00", on fait pareil
        $debut = self::lireDate($data['date_debut']);
        $fin = self::lireDate($data['date_fin']);

        $vehiculeModel = new VehiculeModel(Flight::db());
        $reservationModel = new ReservationModel(Flight::db());

        // Chaque véhicule doit exister, être disponible et libre sur ces dates
        $vehicules = [];
        foreach (array_unique(array_map('intval', $data['vehicules'])) as $idVehicule) {
            $vehicule = $vehiculeModel->getVehiculeById($idVehicule);
            if (!$vehicule || $vehicule['statut'] !== 'disponible') {
                Reponse::erreurV2('INDISPONIBLE', 'Véhicule non disponible', 400, ['vehicules' => "le véhicule $idVehicule n'existe pas ou est en maintenance"]);
                return;
            }
            if ($reservationModel->getConflits($idVehicule, $debut, $fin)) {
                Reponse::erreurV2('INDISPONIBLE', 'Véhicule non disponible', 400, ['vehicules' => $vehicule['immatriculation'] . ' est déjà réservé sur ces dates']);
                return;
            }
            $vehicules[] = $vehicule;
        }

        $id = $reservationModel->createReservation([(int) $data['id_utilisateur'], $debut, $fin, trim($data['motif'])], $vehicules);

        Flight::response()->header('Location', "/api/v2/reservations/$id");
        Reponse::ok(['data' => ReservationPresenterV2::presenter($reservationModel->getReservationById($id))], 201);
    }

    // Date du JSON -> format de la base (AAAA-MM-JJ HH:MM:SS)
    private static function lireDate(string $texte): string
    {
        $date = DateTime::createFromFormat('Y-m-d H:i', $texte) ?: DateTime::createFromFormat('Y-m-d\TH:i', $texte);
        return $date->format('Y-m-d H:i:s');
    }
}
