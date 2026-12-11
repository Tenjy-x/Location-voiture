<?php
namespace app\controllers;

use app\models\ReinitialisationModel;
use app\models\UtilisateurModel;
use app\utils\Auth;
use app\utils\Mail;
use Flight;

/*
 * Mot de passe oublié
 * Étape 1 : page de demande de réinitialisation (saisie de l'e-mail).
 * Étape 2 : jeton aléatoire stocké avec une date d'expiration.
 * Étape 3 : lien de réinitialisation envoyé par e-mail (simulé : écrit dans app/log/mails.log).
 * Les étapes suivantes (nouveau mot de passe) viendront ici.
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
            $this->envoyerLien($user, $jeton);
        }

        // ... mais on affiche TOUJOURS le même message : on ne révèle pas si l'e-mail a un compte.

        Flight::render('MotDePasseOublie', ['email' => '', 'erreur' => null, 'envoye' => true]);
    }

    // Construit le lien avec le jeton EN CLAIR et l'envoie par e-mail (simulé)
    private function envoyerLien($user, $jeton) {
        // Adresse complète du site, par exemple http://localhost:8000
        $site = (Flight::request()->secure ? 'https' : 'http') . '://' . Flight::request()->host;
        $lien = $site . '/reinitialiser?jeton=' . $jeton;

        $message = "Bonjour " . $user['prenom'] . ",\n\n"
                 . "Vous avez demandé à réinitialiser votre mot de passe.\n"
                 . "Cliquez sur ce lien pour en choisir un nouveau :\n\n"
                 . $lien . "\n\n"
                 . "Ce lien est valable " . ReinitialisationModel::DUREE_MINUTES . " minutes et ne peut servir qu'une seule fois.\n"
                 . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.";

        Mail::envoyer($user['email'], 'Réinitialisation de votre mot de passe', $message);
    }
}
