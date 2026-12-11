<?php
namespace app\controllers;

use app\models\ReinitialisationModel;
use app\models\UtilisateurModel;
use app\utils\Auth;
use Flight;

/*
 * Mot de passe oublié
 * Étape 1 : page de demande de réinitialisation (saisie de l'e-mail).
 * Étape 2 : jeton aléatoire stocké avec une date d'expiration.
 * Les étapes suivantes (lien, nouveau mot de passe) viendront ici.
 */
class MotDePasseController {

    // GET /mot-de-passe-oublie : le formulaire
    public function afficherDemande() {
        if (Auth::utilisateur()) {
            Flight::redirect('/vehicules');
            return;
        }
        Flight::render('MotDePasseOublie', ['email' => '', 'erreur' => null, 'envoye' => false]);
    }

    // POST /mot-de-passe-oublie : l'utilisateur envoie son e-mail
    public function demander() {
        $email = trim(Flight::request()->data->email ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Flight::render('MotDePasseOublie', ['email' => $email, 'erreur' => 'Adresse e-mail invalide', 'envoye' => false]);
            return;
        }

        $userModel = new UtilisateurModel(Flight::db());
        $user = $userModel->findByEmail($email);
        if ($user) {
            $reinitialisationModel = new ReinitialisationModel(Flight::db());
            $jeton = $reinitialisationModel->creer($user['id_utilisateur']);
        }

        // ... mais on affiche TOUJOURS le même message : on ne révèle pas si l'e-mail a un compte.

        Flight::render('MotDePasseOublie', ['email' => '', 'erreur' => null, 'envoye' => true]);
    }
}
