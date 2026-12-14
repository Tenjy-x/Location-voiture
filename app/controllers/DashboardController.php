<?php
namespace app\controllers;

use app\models\ReservationModel;
use app\models\VehiculeModel;
use app\utils\Auth;
use Flight;

class DashboardController{

    // Seuil "stock bas" : moins de N véhicules disponibles maintenant
    const SEUIL_DISPONIBLES_BAS = 3;

    public function afficher(){
        $utilisateur = Auth::exiger(['admin']);
        $mois = Flight::request()->query->mois ?? date('Y-m');
        $premierJour = strtotime($mois . '-01');
        $debutMois = date('Y-m-01 00:00:00', $premierJour);
        $finMois = date('Y-m-d 00:00:00', strtotime('+1 month', $premierJour));

        $vehiculeModel = new VehiculeModel(Flight::db());
        $reservationModel = new ReservationModel(Flight::db());

        $filtres = ['recherche' => '', 'type' => '', 'dispo' => ''];
        $totalActifs = $vehiculeModel->countVehicules($filtres);
        $disponibles = $vehiculeModel->compterDisponibles();
        $maintenance = $vehiculeModel->compterMaintenance();

        $debutJour = date('Y-m-d 00:00:00');
        $finJour = date('Y-m-d 00:00:00', strtotime('+1 day'));
        $reservationsJour = $reservationModel->compterPeriodes($debutJour, $finJour);

        $reservationsPeriode = $reservationModel->compterPeriodes($debutMois, $finMois);
        $parJour = $reservationModel->getReservationsParJour($debutMois, $finMois);

        $chiffreAffaires = $reservationModel->chiffreAffaires($debutMois, $finMois);
        $enAttente = $reservationModel->compterEnAttente();

        $estGestion = in_array($utilisateur['role'], ['gestionnaire', 'admin']);
        $retards = $estGestion ? $reservationModel->getEnRetard() : [];
        $nbRetards = $estGestion ? $reservationModel->compterEnRetard() : 0;
        $stockBas = $disponibles < self::SEUIL_DISPONIBLES_BAS;

        $nbJours = (int) date('t', $premierJour);
        $jours = [];
        for ($j = 1; $j <= $nbJours; $j++) {
            $date = $mois . '-' . str_pad($j, 2, '0', STR_PAD_LEFT);
            $jours[$date] = $parJour[$date] ?? 0;
        }
        $maxJour = max(1, max($jours));

        Flight::render('Modal', [
            'page'                => 'TableauDeBord',
            'mois'                => $mois,
            'moisPrec'            => date('Y-m', strtotime('-1 month', $premierJour)),
            'moisSuiv'            => date('Y-m', strtotime('+1 month', $premierJour)),
            'totalActifs'         => $totalActifs,
            'disponibles'         => $disponibles,
            'maintenance'         => $maintenance,
            'reservationsJour'    => $reservationsJour,
            'reservationsPeriode' => $reservationsPeriode,
            'chiffreAffaires'     => $chiffreAffaires,
            'enAttente'           => $enAttente,
            'jours'               => $jours,
            'maxJour'             => $maxJour,
            'retards'             => $retards,
            'nbRetards'           => $nbRetards,
            'stockBas'            => $stockBas,
            'seuilDisponibles'    => self::SEUIL_DISPONIBLES_BAS,
            'filAriane'           => [['label' => 'Tableau de bord']],
        ]);
    }
}