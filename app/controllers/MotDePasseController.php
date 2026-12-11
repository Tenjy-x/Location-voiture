<?php
namespace app\controllers;

use app\models\ReinitialisationModel;
use app\models\UtilisateurModel;
use app\utils\Auth;
use app\utils\Mail;
use Flight;

// Mot de passe oublié : demande, envoi du lien, puis choix du nouveau mot de passe
class MotDePasseController {

    public function afficherDemande() {
        if (Auth::utilisateur()) {
            Flight::redirect('/vehicules');
            return;
        }
        Flight::render('MotDePasseOublie', ['email' => '', 'erreur' => null, 'envoye' => false]);
    }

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


        Flight::render('MotDePasseOublie', ['email' => '', 'erreur' => null, 'envoye' => true]);
    }

    // Page ouverte depuis le lien de l'e-mail
    public function afficherReinitialisation() {
        $jeton = Flight::request()->query->jeton ?? '';
        $reinitialisationModel = new ReinitialisationModel(Flight::db());

        if (!is_string($jeton) || !$reinitialisationModel->trouverValide($jeton)) {
            Flight::render('Reinitialiser', ['etat' => 'invalide']);
            return;
        }
        Flight::render('Reinitialiser', ['etat' => 'formulaire', 'jeton' => $jeton, 'erreurs' => []]);
    }

    public function reinitialiser() {
        $data = Flight::request()->data;
        $jeton = $data->jeton ?? '';
        $nouveau = $data->nouveau ?? '';
        $confirmation = $data->confirmation ?? '';

        // On revérifie : le lien a pu expirer pendant que la page était ouverte
        $reinitialisationModel = new ReinitialisationModel(Flight::db());
        $demande = is_string($jeton) ? $reinitialisationModel->trouverValide($jeton) : false;
        if (!$demande) {
            Flight::render('Reinitialiser', ['etat' => 'invalide']);
            return;
        }

        $erreurs = [];
        if (strlen($nouveau) < 4) {
            $erreurs['nouveau'] = 'Au moins 4 caractères.';
        }
        if ($nouveau !== $confirmation) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }
        if ($erreurs) {
            Flight::render('Reinitialiser', ['etat' => 'formulaire', 'jeton' => $jeton, 'erreurs' => $erreurs]);
            return;
        }

        $userModel = new UtilisateurModel(Flight::db());
        $userModel->updateMotDePasse([password_hash($nouveau, PASSWORD_DEFAULT), $demande['id_utilisateur']]);
        $reinitialisationModel->invaliderPourUtilisateur($demande['id_utilisateur']);

        Flight::render('Reinitialiser', ['etat' => 'termine']);
    }

    // L'e-mail est simulé : il est écrit dans app/log/mails.log
    private function envoyerLien($user, $jeton) {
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
