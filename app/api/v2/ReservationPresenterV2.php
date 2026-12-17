<?php
namespace app\api\v2;

// La v2 choisit ses champs et leur forme
class ReservationPresenterV2
{
    public static function presenter(array $r): array
    {
        return [
            'id'           => (int) $r['id_reservation'],
            'utilisateur'  => $r['prenom'] . ' ' . $r['nom'],
            'date_debut'   => $r['date_debut'],
            'date_fin'     => $r['date_fin'],
            'motif'        => $r['motif'],
            'statut'       => $r['statut'],
            'montant'      => ['valeur' => (int) $r['total'], 'devise' => 'MGA'],
            'date_demande' => $r['date_reservation'],
        ];
    }
}



