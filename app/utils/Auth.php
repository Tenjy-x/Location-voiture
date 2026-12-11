<?php
namespace app\utils;

use app\models\JetonModel;
use app\models\PreferenceModel;
use app\models\UtilisateurModel;
use Flight;

// Le JWT est dans un cookie et dans la table jeton.
// À la déconnexion on le révoque en base, il ne marche plus.
class Auth {

    public static function connecter($user) {
        $config = Flight::get('config');
        $expiration = time() + $config['jwt_duree'];
        $jwt = Jwt::creer(['id' => $user['id_utilisateur'], 'exp' => $expiration], $config['jwt_secret']);

        $jetonModel = new JetonModel(Flight::db());
        $jetonModel->createJeton([$user['id_utilisateur'], $jwt, date('Y-m-d H:i:s', $expiration)]);

        setcookie('jeton', $jwt, $expiration, '/', '', false, true); // true = httponly
    }

    // Renvoie l'utilisateur connecté, ou null
    public static function utilisateur() {
        $jwt = $_COOKIE['jeton'] ?? '';
        $donnees = Jwt::lire($jwt, Flight::get('config')['jwt_secret']);
        $jetonModel = new JetonModel(Flight::db());

        if ($donnees === null || !$jetonModel->estValide($jwt)) {
            return null;
        }
        $userModel = new UtilisateurModel(Flight::db());
        $user = $userModel->findById($donnees['id']); // le rôle vient de la base

        // La langue vient aussi de la base : on la retrouve sur n'importe quel navigateur
        if ($user) {
            $preferenceModel = new PreferenceModel(Flight::db());
            Langue::charger($preferenceModel->get($user['id_utilisateur'])['langue']);
        }
        return $user;
    }

    public static function deconnecter() {
        $jetonModel = new JetonModel(Flight::db());
        $jetonModel->revoquer($_COOKIE['jeton'] ?? '');
        setcookie('jeton', '', time() - 3600, '/');
    }

    // Pas connecté : /login. Mauvais rôle : 403.
    public static function exiger($roles = []) {
        $user = self::utilisateur();
        if (!$user) {
            Flight::redirect('/login');
            exit;
        }
        if (!empty($roles) && !in_array($user['role'], $roles)) {
            Flight::halt(403, Flight::view()->fetch('Modal', ['page' => '403']));
        }
        return $user;
    }
}
