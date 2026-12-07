<?php
namespace app\models;

class UtilisateurModel {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function findByEmail($email) {
        $st = $this->db->prepare("SELECT * FROM utilisateur WHERE email = ? AND est_actif = TRUE");
        $st->execute([$email]);
        return $st->fetch();
    }

    public function findById($id) {
        $st = $this->db->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ? AND est_actif = TRUE");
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

    public function setActif($id, $actif) {
        $st = $this->db->prepare("UPDATE utilisateur SET est_actif = ? WHERE id_utilisateur = ?");
        $st->execute([$actif ? 1 : 0, $id]);
    }

    public function compterAdminsActifs() {
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM utilisateur WHERE role = 'admin' AND est_actif = TRUE");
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
        return $this->findById($this->db->lastInsertId());
    }
}
