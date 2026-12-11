<?php
namespace app\models;

class UtilisateurModel {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function findByEmail($email) {
        $st = $this->db->prepare("SELECT * FROM utilisateur WHERE email = ? AND deleted_at IS NULL");
        $st->execute([$email]);
        return $st->fetch();
    }

    public function findById($id) {
        $st = $this->db->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ? AND deleted_at IS NULL");
        $st->execute([$id]);
        return $st->fetch();
    }

    public function getAllUsers() {
        $st = $this->db->prepare("SELECT * FROM utilisateur ORDER BY nom, prenom");
        $st->execute();
        return $st->fetchAll();
    }

    public function findByIdInclusInactif($id) {
        $st = $this->db->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ?");
        $st->execute([$id]);
        return $st->fetch();
    }

    public function setActif($id) {
        $st = $this->db->prepare("UPDATE utilisateur SET deleted_at = datetime('now', 'localtime') WHERE id_utilisateur = ?");
        $st->execute([$id]);
    }

    public function restaurer($id){
        $st = $this->db->prepare("UPDATE utilisateur SET deleted_at = NULL WHERE id_utilisateur = ? AND deleted_at IS NOT NULL");
        $st->execute([$id]);
    }

    public function getUtilisateursSupprimes() {
        $st = $this->db->prepare("SELECT * FROM utilisateur WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC");
        $st->execute();
        return $st->fetchAll();
    }

    // Un utilisateur lié à des réservations ou à l'historique ne peut pas être effacé
    public function aDesDonneesLiees($id) {
        $st = $this->db->prepare("SELECT
            (SELECT COUNT(*) FROM reservation_voiture WHERE id_utilisateur = ?) +
            (SELECT COUNT(*) FROM historique_statut WHERE id_utilisateur = ?) AS total");
        $st->execute([$id, $id]);
        return (int) $st->fetch()['total'] > 0;
    }

    public function supprimerDefinitivement($id) {
        $st = $this->db->prepare("DELETE FROM utilisateur WHERE id_utilisateur = ? AND deleted_at IS NOT NULL");
        $st->execute([$id]);
    }

    public function compterAdminsActifs() {
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM utilisateur WHERE role = 'admin' AND deleted_at IS NULL");
        $st->execute();
        return (int) $st->fetch()['total'];
    }

    public function updateRole($data) {
        $st = $this->db->prepare("UPDATE utilisateur SET role = ? WHERE id_utilisateur = ?");
        $st->execute($data);
    }

    public function createUser($data) {
        $st = $this->db->prepare("INSERT INTO utilisateur(nom, prenom, email, mot_de_passe) VALUES (?,?,?,?)");
        $st->execute($data);
        return $this->findByIdInclusInactif($this->db->lastInsertId());
    }

    public function emailPrisParAutre($email, $id) {
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM utilisateur WHERE email = ? AND id_utilisateur <> ?");
        $st->execute([$email, $id]);
        return $st->fetch()['total'] > 0;
    }

    // Pas de colonne role ici : le profil ne peut pas changer le rôle
    public function updateProfil($data) {
        $st = $this->db->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, email = ? WHERE id_utilisateur = ?");
        $st->execute($data);
    }

    public function updateMotDePasse($data) {
        $st = $this->db->prepare("UPDATE utilisateur SET mot_de_passe = ? WHERE id_utilisateur = ?");
        $st->execute($data);
    }

    public function marquerEmailVerifie($id, $email){
        $st = $this->db->prepare("UPDATE utilisateur SET email = ?, email_verifie_le = datetime('now', 'localtime'), email_en_attente = NULL WHERE id_utilisateur = ?");
        $st->execute([$email, $id]);
    }
}
