<?php
namespace app\controllers;

use app\models\ReservationModel;
use app\utils\Auth;
use Flight;

class CalendrierController {

    public function afficher() {
        Auth::exiger();
        // Mois affiché : ?mois=2026-12 (par défaut le mois actuel)
        $mois = Flight::request()->query->mois ?? date('Y-m');
        if (!preg_match('/^\d{4}-\d{2}$/', $mois)) {
            $mois = date('Y-m');
        }
        $premierJour = strtotime($mois . '-01');
        $nbJours = (int) date('t', $premierJour);
        $debutMois = date('Y-m-01 00:00:00', $premierJour);
        $finMois = date('Y-m-d 00:00:00', strtotime('+1 month', $premierJour));

        $reservationModel = new ReservationModel(Flight::db());
        $reservations = $reservationModel->getReservationsEntre($debutMois, $finMois);

        // On range les réservations par jour : $parJour['2026-12-08'] = [...]
        $parJour = [];
        for ($j = 1; $j <= $nbJours; $j++) {
            $date = $mois . '-' . str_pad($j, 2, '0', STR_PAD_LEFT);
            $parJour[$date] = [];
            foreach ($reservations as $r) {
                // la réservation touche ce jour ?
                if ($r['date_debut'] < $date . ' 23:59:59' && $r['date_fin'] > $date . ' 00:00:00') {
                    $parJour[$date][] = $r;
                }
            }
        }

        Flight::render('Modal', [
            'page'       => 'Calendrier',
            'mois'       => $mois,
            'parJour'    => $parJour,
            'decalage'   => (int) date('N', $premierJour) - 1, // cases vides avant le 1er (lundi = 0)
            'moisPrec'   => date('Y-m', strtotime('-1 month', $premierJour)),
            'moisSuiv'   => date('Y-m', strtotime('+1 month', $premierJour)),
            'filAriane'  => [['label' => 'Calendrier']],
        ]);
    }
}
