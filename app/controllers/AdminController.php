<?php
namespace app\controllers;

use app\models\AuditModel;
use app\models\ReservationModel;
use app\models\UtilisateurModel;
use app\utils\Auth;
use Flight;

class AdminController {

    // Le gestionnaire voit la liste sans les boutons
    public function utilisateurs() {
        Auth::exiger(['gestionnaire', 'admin']);
        $userModel = new UtilisateurModel(Flight::db());
        Flight::render('Modal', [
            'page'         => 'Utilisateurs',
            'utilisateurs' => $userModel->getAllUsers(),
            'filAriane'    => [['label' => 'Administration'], ['label' => 'Utilisateurs']],
        ]);
    }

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
        $cible = $userModel->findByIdInclusInactif($id);
        if (!$cible) {
            Flight::notFound();
            return;
        }
        $userModel->updateRole([$role, $id]);

        $auditModel = new AuditModel(Flight::db());
        $auditModel->enregistrer(
            $admin['id_utilisateur'],
            'changement_role',
            $cible['email'],
            $cible['role'] . ' -> ' . $role,
            Flight::request()->ip
        );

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
        if ($cible['role'] === 'admin' && empty($cible['deleted_at']) && $userModel->compterAdminsActifs() <= 1) {
            Flight::redirect('/admin/utilisateurs?erreur=Impossible de désactiver le dernier admin actif');
            return;
        }
        $userModel->setActif($id);

        $auditModel = new AuditModel(Flight::db());
        $auditModel->enregistrer(
            $admin['id_utilisateur'],
            'desactivation_utilisateur',
            $cible['email'],
            $cible['prenom'] . ' ' . $cible['nom'],
            Flight::request()->ip
        );

        Flight::redirect('/admin/utilisateurs?msg=Utilisateur désactivé');
    }

    public function reactiver($id) {
        $admin = Auth::exiger(['admin']);
        $userModel = new UtilisateurModel(Flight::db());
        $cible = $userModel->findByIdInclusInactif($id);
        if (!$cible) {
            Flight::notFound();
            return;
        }
        $userModel->restaurer($id);

        $auditModel = new AuditModel(Flight::db());
        $auditModel->enregistrer(
            $admin['id_utilisateur'],
            'reactivation_utilisateur',
            $cible['email'],
            $cible['prenom'] . ' ' . $cible['nom'],
            Flight::request()->ip
        );

        Flight::redirect('/admin/utilisateurs?msg=Utilisateur réactivé');
    }
}
