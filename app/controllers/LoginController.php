<?php
namespace app\controllers;

use app\models\UtilisateurModel;
use app\models\TentativeModel;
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
        $ip = Flight::request()->ip;
        

        $tentativeModel = new TentativeModel(Flight::db());
        $tentativeModel->purger();

        if ($tentativeModel->compterEchecsRecents($email, $ip) >= 5) {
            Flight::render('Login', ['email' => $email, 'error' => 'Trop de tentatives. Reessayez dans 1 minutes']);
            return;
        }

        $userModel = new UtilisateurModel(Flight::db());
        $user = $userModel->findByEmail($email);
        // Même message si l'email ou le mot de passe est faux (on ne dit pas lequel)
        if (!$user || !password_verify($password, $user['mot_de_passe'])) {
            $tentativeModel->enregistrer($email, $ip, false);
            Flight::render('Login', ['email' => $email, 'error' => 'Email ou mot de passe incorrect']);
            return;
        }

        $tentativeModel->reinitialiser($email);
        Auth::connecter($user);
        Flight::redirect('/vehicules');
    }

    public function deconnexion() {
        Auth::deconnecter();
        Flight::redirect('/login');
    }

    public function inscription(){
        $utilisateur = new UtilisateurModel(Flight::db());
        $nom = Flight::request()->data->nom;
        $prenom = Flight::request()->data->prenom;
        $email = Flight::request()->data->email;
        $mot_de_passe = Flight::request()->data->mot_de_passe;
        $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
        $data = [$nom, $prenom, $email, $mot_de_passe_hash];
        $creation = $utilisateur->createUser($data);

        Auth::connecter($creation);
        Flight::redirect('/vehicules');
    }

    public function inscriptionPage(){
        Flight::render('Inscription');
    }
}
 