<?php
namespace app\controllers;

use app\models\AuditModel;
use app\models\UtilisateurModel;
use app\models\TentativeModel;
use app\models\VerificationEmailModel;
use app\utils\Auth;
use app\utils\Mailer;
use Flight;

class LoginController {

    public function afficher() {
        if (Auth::utilisateur()) {
            Flight::redirect('/vehicules');
            return;
        }
        Flight::render('Login', [
            'email'  => '',
            'msg'    => Flight::request()->query->msg ?? null,
            'erreur' => Flight::request()->query->erreur ?? null,
        ]);
    }

    public function connexion() {
        $email = trim(Flight::request()->data->email ?? '');
        $password = Flight::request()->data->password ?? '';
        $ip = Flight::request()->ip;

        $tentativeModel = new TentativeModel(Flight::db());
        $tentativeModel->purger();

        $auditModel = new AuditModel(Flight::db());

        if ($tentativeModel->compterEchecsRecents($email, $ip) >= 5) {
            $auditModel->enregistrer(null, 'connexion_bloquee', $email, 'Trop de tentatives échouées', $ip);
            Flight::render('Login', ['email' => $email, 'error' => 'Trop de tentatives. Reessayez dans 1 minutes', 'msg' => null, 'erreur' => null]);
            return;
        }

        $userModel = new UtilisateurModel(Flight::db());
        $user = $userModel->findByEmail($email);
        // Même message dans les deux cas, on ne dit pas ce qui est faux
        if (!$user || !password_verify($password, $user['mot_de_passe'])) {
            $tentativeModel->enregistrer($email, $ip, false);
            // On journalise l'échec sans jamais écrire le mot de passe
            $details = $user ? 'Mot de passe incorrect' : 'Adresse e-mail inconnue';
            $idAuteur = $user ? $user['id_utilisateur'] : null;
            $auditModel->enregistrer($idAuteur, 'connexion_echouee', $email, $details, $ip);
            Flight::render('Login', ['email' => $email, 'error' => 'Email ou mot de passe incorrect', 'msg' => null, 'erreur' => null]);
            return;
        }

        if (empty($user['email_verifie_le'])) {
            Flight::render('Login', [
                'email'  => $email,
                'error'  => 'Adresse e-mail non vérifiée. Consultez votre e-mail ou demandez un nouveau lien.',
                'msg'    => null,
                'erreur' => null,
            ]);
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
        $nom = trim(Flight::request()->data->nom ?? '');
        $prenom = trim(Flight::request()->data->prenom ?? '');
        $email = trim(Flight::request()->data->email ?? '');
        $mot_de_passe = Flight::request()->data->mot_de_passe ?? '';

        if ($nom === '' || $prenom === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($mot_de_passe) < 4) {
            Flight::render('Inscription', ['erreur' => 'Données invalides (mot de passe : 4 caractères minimum).', 'nom' => $nom, 'prenom' => $prenom, 'email' => $email]);
            return;
        }
        if ($utilisateur->findByEmail($email)) {
            Flight::render('Inscription', ['erreur' => 'Cet e-mail est déjà utilisé.', 'nom' => $nom, 'prenom' => $prenom, 'email' => $email]);
            return;
        }

        $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
        $creation = $utilisateur->createUser([$nom, $prenom, $email, $mot_de_passe_hash]);

        $verification = new VerificationEmailModel(Flight::db());
        $jeton = $verification->creer($creation['id_utilisateur'], $email);

        $base = rtrim(Flight::get('config')['base_url'] ?? '', '/');
        if ($base === '') {
            $req = Flight::request();
            $base = $req->scheme . '://' . $req->host;
        }
        $lien = $base . '/verification-email?jeton=' . urlencode($jeton);
        Mailer::envoyerVerification($email, $lien);

        Flight::redirect('/login?msg=' . urlencode('Compte créé. Vérifiez votre e-mail pour activer votre compte.'));
    }

    public function inscriptionPage(){
        Flight::render('Inscription', ['erreur' => null, 'nom' => '', 'prenom' => '', 'email' => '']);
    }
}
 