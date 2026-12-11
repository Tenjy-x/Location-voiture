<?php
namespace app\models;

class PreferenceModel {
    private $db;

    const LANGUES = ['fr', 'en'];

    public function __construct($db) {
        $this->db = $db;
    }

    // Pas encore de ligne : on renvoie les valeurs par défaut
    public function get($idUtilisateur) {
        $st = $this->db->prepare("SELECT langue, notifications FROM preference_utilisateur WHERE id_utilisateur = ?");
        $st->execute([$idUtilisateur]);
        return $st->fetch() ?: ['langue' => 'fr', 'notifications' => 1];
    }

    // Crée la ligne la première fois, la met à jour ensuite
    public function enregistrer($idUtilisateur, $langue, $notifications) {
        $st = $this->db->prepare("INSERT INTO preference_utilisateur (id_utilisateur, langue, notifications)
                                  VALUES (?, ?, ?)
                                  ON CONFLICT(id_utilisateur) DO UPDATE SET
                                      langue = excluded.langue,
                                      notifications = excluded.notifications,
                                      date_modification = datetime('now', 'localtime')");
        $st->execute([$idUtilisateur, $langue, $notifications]);
    }
}
