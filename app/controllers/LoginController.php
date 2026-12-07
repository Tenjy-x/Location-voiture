<?php
namespace app\controllers;

use app\models\UtilisateurModel;
use app\utils\Auth;
use Flight;

class LoginController {

    public function afficher() {
        if (Auth::utilisateur()) {
            Flight::redirect('/vehicules');
            return;
        }
        Flight::render('Login', ['email' => '']);
    }

    public function connexion() {
        $email = trim(Flight::request()->data->email ?? '');
        $password = Flight::request()->data->password ?? '';

        $userModel = new UtilisateurModel(Flight::db());
        $user = $userModel->findByEmail($email);

        // Même message si l'email ou le mot de passe est faux (on ne dit pas lequel)
        if (!$user || !password_verify($password, $user['mot_de_passe'])) {
            Flight::render('Login', ['email' => $email, 'error' => 'Email ou mot de passe incorrect']);
            return;
        }

        Auth::connecter($user);
        Flight::redirect('/vehicules');
    }

    public function deconnexion() {
        Auth::deconnecter();
        Flight::redirect('/login');
    }
}
