<?php
namespace app\controllers;

use app\models\AuditModel;
use app\models\UtilisateurModel;
use app\utils\Auth;
use Flight;

// Écran de consultation du journal : réservé à l'administrateur
class JournalController {

    public function afficher() {
        Auth::exiger(['admin']);
        $query = Flight::request()->query;

        $filtres = [
            'action'      => $query->action ?? '',
            'utilisateur' => $query->utilisateur ?? '',
            'date_debut'  => $query->date_debut ?? '',
            'date_fin'    => $query->date_fin ?? '',
        ];
        $page = max(1, (int) ($query->page ?? 1));
        $parPage = 20;

        $auditModel = new AuditModel(Flight::db());
        $total = $auditModel->compter($filtres);
        $nbPages = max(1, (int) ceil($total / $parPage));
        if ($page > $nbPages) {
            $page = $nbPages;
        }
        $logs = $auditModel->lister($filtres, $page, $parPage);

        $userModel = new UtilisateurModel(Flight::db());

        Flight::render('Modal', [
            'page'         => 'Journal',
            'logs'         => $logs,
            'filtres'      => $filtres,
            'pageActu'     => $page,
            'nbPages'      => $nbPages,
            'total'        => $total,
            'utilisateurs' => $userModel->getAllUsers(),
            'actions'      => $auditModel->actionsDisponibles(),
            'filAriane'    => [['label' => 'Administration'], ['label' => 'Journal']],
        ]);
    }
}
