<?php
namespace app\models;

// Jetons "mot de passe oublié". En base on garde seulement le hash du jeton,
// comme pour un mot de passe.
class ReinitialisationModel {
    const DUREE_MINUTES = 30;

    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public static function empreinte($jeton) {
        return hash('sha256', $jeton);
    }

    // Renvoie le jeton en clair pour construire le lien
    public function creer($idUtilisateur) {
        $jeton = bin2hex(random_bytes(32));
        $st = $this->db->prepare("INSERT INTO reinitialisation_mdp (id_utilisateur, jeton_hash, date_expiration)
                                  VALUES (?, ?, datetime('now', 'localtime', ?))");
        $st->execute([$idUtilisateur, self::empreinte($jeton), '+' . self::DUREE_MINUTES . ' minutes']);
        return $jeton;
    }

    // Renvoie la demande si le jeton existe et n'est pas expiré
    public function trouverValide($jeton) {
        $st = $this->db->prepare("SELECT * FROM reinitialisation_mdp
                                  WHERE jeton_hash = ? AND date_expiration > datetime('now', 'localtime')");
        $st->execute([self::empreinte($jeton)]);
        return $st->fetch();
    }
}
