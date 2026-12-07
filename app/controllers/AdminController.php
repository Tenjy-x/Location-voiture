<?php
namespace app\controllers;

use app\models\UtilisateurModel;
use app\utils\Auth;
use Flight;

class AdminController {

    public function utilisateurs() {
        Auth::exiger(['admin']);
        $userModel = new UtilisateurModel(Flight::db());
        Flight::render('Modal', [
            'page'         => 'Utilisateurs',
            'utilisateurs' => $userModel->getAllUsers(),
            'filAriane'    => [['label' => 'Administration'], ['label' => 'Utilisateurs']],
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
}
