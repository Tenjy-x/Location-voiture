<?php
namespace app\controllers;

use app\models\ReservationModel;
use app\models\UtilisateurModel;
use app\utils\Auth;
use Flight;

class AdminController {

    // Liste : admin (avec les actions) et gestionnaire (lecture seule)
    public function utilisateurs() {
        Auth::exiger(['gestionnaire', 'admin']);
        $userModel = new UtilisateurModel(Flight::db());
        Flight::render('Modal', [
            'page'         => 'Utilisateurs',
            'utilisateurs' => $userModel->getAllUsers(),
            'filAriane'    => [['label' => 'Administration'], ['label' => 'Utilisateurs']],
        ]);
    }

    // Détail d'un utilisateur (lecture seule) : admin et gestionnaire
    public function detail($id) {
        Auth::exiger(['gestionnaire', 'admin']);
        $userModel = new UtilisateurModel(Flight::db());
        $u = $userModel->findByIdInclusInactif($id);
        if (!$u) {
            Flight::notFound();
            return;
        }
        $reservationModel = new ReservationModel(Flight::db());
        Flight::render('Modal', [
            'page'         => 'UtilisateurDetail',
            'u'            => $u,
            'reservations' => $reservationModel->getReservationsByUser($id),
            'filAriane'    => [
                ['label' => 'Utilisateurs', 'url' => '/admin/utilisateurs'],
                ['label' => $u['prenom'] . ' ' . $u['nom']],
            ],
        ]);
    }

    public function changerRole($id) {
        $admin = Auth::exiger(['admin']);
        $role = Flight::request()->data->role ?? '';
        if (!in_array($role, ['employe', 'gestionnaire', 'admin']) || $id == $admin['id_utilisateur']) {
            Flight::redirect('/admin/utilisateurs?erreur=Modification impossible');
            return;
        }
        $userModel = new UtilisateurModel(Flight::db());
        $userModel->updateRole([$role, $id]);
        Flight::redirect('/admin/utilisateurs?msg=Rôle modifié');
    }

    public function desactiver($id) {
        $admin = Auth::exiger(['admin']);
        $userModel = new UtilisateurModel(Flight::db());
        $cible = $userModel->findByIdInclusInactif($id);
        if (!$cible) {
            Flight::notFound();
            return;
        }
        if ($id == $admin['id_utilisateur']) {
            Flight::redirect('/admin/utilisateurs?erreur=Vous ne pouvez pas vous désactiver');
            return;
        }
        if ($cible['role'] === 'admin' && $cible['est_actif'] && $userModel->compterAdminsActifs() <= 1) {
            Flight::redirect('/admin/utilisateurs?erreur=Impossible de désactiver le dernier admin actif');
            return;
        }
        $userModel->setActif($id, false);
        Flight::redirect('/admin/utilisateurs?msg=Utilisateur désactivé');
    }

    public function reactiver($id) {
        Auth::exiger(['admin']);
        $userModel = new UtilisateurModel(Flight::db());
        if (!$userModel->findByIdInclusInactif($id)) {
            Flight::notFound();
            return;
        }
        $userModel->setActif($id, true);
        Flight::redirect('/admin/utilisateurs?msg=Utilisateur réactivé');
    }
}
