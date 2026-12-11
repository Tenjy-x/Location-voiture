<?php
namespace app\controllers;

use app\models\UtilisateurModel;
use app\models\VerificationEmailModel;
use Flight;

class VerificationEmailController{
    public function verifier(){
        $jeton = Flight::request()->query->jeton ?? '';
        if ($jeton === '') {
            Flight::redirect('/login?erreur=' . urlencode('Lien de vérification invalide.'));
            return;
        }

        $verificationModel = new VerificationEmailModel(Flight::db());
        $ligne = $verificationModel->trouverValide($jeton);
        if (!$ligne) {
            Flight::redirect('/login?erreur=' . urlencode('Lien invalide ou expiré. Demandez un nouveau lien.'));
            return;
        }

        $userModel = new UtilisateurModel(Flight::db());
        $userModel->marquerEmailVerifie($ligne['id_utilisateur'], $ligne['email_cible']);
        $verificationModel->marquerUtilise($ligne['id_verification']);

        Flight::redirect('/login?msg=' . urlencode('Adresse e-mail confirmée. Vous pouvez vous connecter.'));
    }
}