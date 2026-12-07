<?php
namespace app\models;

// Chaque JWT créé est enregistré ici : à la déconnexion on le marque "révoqué".
class JetonModel {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function createJeton($data) {
        $st = $this->db->prepare("INSERT INTO jeton (id_utilisateur, valeur, date_expiration) VALUES (?, ?, ?)");
        $st->execute($data);
    }

    // Le jeton est valide s'il existe, n'est pas révoqué et n'est pas expiré
    public function estValide($jeton) {
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM jeton WHERE valeur = ? AND est_revoque = FALSE AND date_expiration > datetime('now', 'localtime')");
        $st->execute([$jeton]);
        return $st->fetch()['total'] > 0;
    }

    public function revoquer($jeton) {
        $st = $this->db->prepare("UPDATE jeton SET est_revoque = TRUE WHERE valeur = ?");
        $st->execute([$jeton]);
    }
}
