<?php
namespace app\controllers;

use app\models\UtilisateurModel;
use app\utils\Auth;
use Flight;

class ProfilController {

    // GET /profil
    public function afficher() {
        $user = Auth::exiger();
        $this->afficherPage($user, $user, [], []);
    }

    // POST /profil : modifier le nom, le prénom et l'e-mail
    public function modifierInfos() {
        $user = Auth::exiger();
        $data = Flight::request()->data;

        // Règle : aucun champ « role » n'est accepté dans une requête de profil.
        // Le formulaire n'en envoie pas : s'il y en a un, la requête a été trafiquée.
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

        // On n'envoie au modèle QUE ces 4 valeurs : le rôle ne peut pas changer.
        $userModel->updateProfil([$saisie['nom'], $saisie['prenom'], $saisie['email'], $user['id_utilisateur']]);
        Flight::redirect('/profil?msg=Profil modifié');
    }

    // POST /profil/mot-de-passe : changer le mot de passe (l'ancien est obligatoire)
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

    private function afficherPage($user, $saisie, $erreursInfos, $erreursMdp) {
        Flight::render('Modal', [
            'page'         => 'Profil',
            'user'         => $user,
            'saisie'       => $saisie,
            'erreursInfos' => $erreursInfos,
            'erreursMdp'   => $erreursMdp,
            'filAriane'    => [['label' => 'Mon profil']],
        ]);
    }
}
