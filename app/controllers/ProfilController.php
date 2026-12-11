<?php
namespace app\controllers;

use app\models\PreferenceModel;
use app\models\UtilisateurModel;
use app\utils\Auth;
use app\utils\Langue;
use Flight;

class ProfilController {

    public function afficher() {
        $user = Auth::exiger();
        $this->afficherPage($user, $user, [], []);
    }

    public function modifierInfos() {
        $user = Auth::exiger();
        $data = Flight::request()->data;

        // Le formulaire n'envoie jamais de rôle : s'il y en a un, on refuse
        if (isset($data->role)) {
            Flight::redirect('/profil?erreur=Le rôle ne peut pas être modifié depuis le profil');
            return;
        }

        $saisie = [
            'nom'    => trim($data->nom ?? ''),
            'prenom' => trim($data->prenom ?? ''),
            'email'  => trim($data->email ?? ''),
        ];

        $userModel = new UtilisateurModel(Flight::db());
        $erreurs = [];
        if ($saisie['nom'] === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }
        if ($saisie['prenom'] === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        }
        if (!filter_var($saisie['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'E-mail invalide.';
        } elseif ($userModel->emailPrisParAutre($saisie['email'], $user['id_utilisateur'])) {
            $erreurs['email'] = 'Cet e-mail est déjà utilisé.';
        }

        if ($erreurs) {
            $this->afficherPage($user, $saisie, $erreurs, []);
            return;
        }

        $userModel->updateProfil([$saisie['nom'], $saisie['prenom'], $saisie['email'], $user['id_utilisateur']]);
        Flight::redirect('/profil?msg=Profil modifié');
    }

    public function changerMotDePasse() {
        $user = Auth::exiger();
        $data = Flight::request()->data;

        if (isset($data->role)) {
            Flight::redirect('/profil?erreur=Le rôle ne peut pas être modifié depuis le profil');
            return;
        }

        $ancien       = $data->ancien ?? '';
        $nouveau      = $data->nouveau ?? '';
        $confirmation = $data->confirmation ?? '';

        $erreurs = [];
        if (!password_verify($ancien, $user['mot_de_passe'])) {
            $erreurs['ancien'] = 'Ancien mot de passe incorrect.';
        }
        if (strlen($nouveau) < 4) {
            $erreurs['nouveau'] = 'Au moins 4 caractères.';
        }
        if ($nouveau !== $confirmation) {
            $erreurs['confirmation'] = 'Les deux mots de passe ne sont pas identiques.';
        }

        if ($erreurs) {
            $this->afficherPage($user, $user, [], $erreurs);
            return;
        }

        $userModel = new UtilisateurModel(Flight::db());
        $userModel->updateMotDePasse([password_hash($nouveau, PASSWORD_DEFAULT), $user['id_utilisateur']]);
        Flight::redirect('/profil?msg=Mot de passe modifié');
    }

    public function modifierPreferences() {
        $user = Auth::exiger();
        $data = Flight::request()->data;

        $langue = $data->langue ?? 'fr';
        if (!in_array($langue, PreferenceModel::LANGUES)) {
            Flight::redirect('/profil?erreur=Langue inconnue');
            return;
        }
        // Une case décochée n'est pas envoyée du tout
        $notifications = isset($data->notifications) ? 1 : 0;

        $preferenceModel = new PreferenceModel(Flight::db());
        $preferenceModel->enregistrer($user['id_utilisateur'], $langue, $notifications);

        Langue::charger($langue);
        Flight::redirect('/profil?msg=' . urlencode(Langue::t('msg.preferences')));
    }

    private function afficherPage($user, $saisie, $erreursInfos, $erreursMdp) {
        $preferenceModel = new PreferenceModel(Flight::db());
        Flight::render('Modal', [
            'preferences'  => $preferenceModel->get($user['id_utilisateur']),
            'page'         => 'Profil',
            'user'         => $user,
            'saisie'       => $saisie,
            'erreursInfos' => $erreursInfos,
            'erreursMdp'   => $erreursMdp,
            'filAriane'    => [['label' => Langue::t('menu.profil')]],
        ]);
    }
}
