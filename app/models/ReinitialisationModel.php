<?php
namespace app\models;

/*
 * Jetons de réinitialisation du mot de passe (table reinitialisation_mdp)
 *
 * - Le jeton est ALÉATOIRE : random_bytes(32) = 32 octets imprévisibles, écrits en 64 caractères hexadécimaux.
 * - On stocke seulement son EMPREINTE (hash SHA-256), comme pour un mot de passe :
 *   quelqu'un qui lit la base ne peut pas s'en servir pour changer le mot de passe d'un autre.
 * - Il a une DATE D'EXPIRATION : il ne marche que pendant DUREE_MINUTES.
 */
class ReinitialisationModel {
    const DUREE_MINUTES = 30;

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    // Empreinte du jeton : c'est elle qu'on enregistre et qu'on recherche
    public static function empreinte($jeton) {
        return hash('sha256', $jeton);
    }

    // Crée un jeton pour cet utilisateur et renvoie le jeton EN CLAIR (il servira à construire le lien)
    public function creer($idUtilisateur) {
        $jeton = bin2hex(random_bytes(32));
        $st = $this->db->prepare("INSERT INTO reinitialisation_mdp (id_utilisateur, jeton_hash, date_expiration)
                                  VALUES (?, ?, datetime('now', 'localtime', ?))");
        $st->execute([$idUtilisateur, self::empreinte($jeton), '+' . self::DUREE_MINUTES . ' minutes']);
        return $jeton;
    }
}
