<?php
namespace app\utils;

use app\models\JetonModel;
use app\models\UtilisateurModel;
use Flight;

/*
 * Le JWT est gardé dans un cookie "jeton" et aussi enregistré dans la table jeton.
 * À la déconnexion on le marque "révoqué" en base : il ne marche plus.
 */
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
            return null; // pas de jeton, jeton faux, expiré ou déconnecté
        }
        $userModel = new UtilisateurModel(Flight::db());
        return $userModel->findById($donnees['id']); // le rôle vient de la base
    }

    public static function deconnecter() {
        $jetonModel = new JetonModel(Flight::db());
        $jetonModel->revoquer($_COOKIE['jeton'] ?? '');
        setcookie('jeton', '', time() - 3600, '/');
    }

    // Bloque la page si pas connecté (-> /login) ou mauvais rôle (-> 403)
    // Exemple : Auth::exiger(['gestionnaire', 'admin']);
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
