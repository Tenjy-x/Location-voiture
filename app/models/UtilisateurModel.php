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
        $st = $this->db->prepare("UPDATE utilisateur SET deleted_at = NULL WHERE id_utilisateur = ?");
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
        return $this->findById($this->db->lastInsertId());
    }

    // ---- Profil ----

    // L'e-mail est-il déjà pris par un AUTRE utilisateur ?
    public function emailPrisParAutre($email, $id) {
        $st = $this->db->prepare("SELECT COUNT(*) AS total FROM utilisateur WHERE email = ? AND id_utilisateur <> ?");
        $st->execute([$email, $id]);
        return $st->fetch()['total'] > 0;
    }

    // $data = [nom, prenom, email, id_utilisateur]
    // Le rôle n'est PAS dans cette requête : le profil ne peut jamais le changer.
    public function updateProfil($data) {
        $st = $this->db->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, email = ? WHERE id_utilisateur = ?");
        $st->execute($data);
    }

    // $data = [mot_de_passe_hache, id_utilisateur]
    public function updateMotDePasse($data) {
        $st = $this->db->prepare("UPDATE utilisateur SET mot_de_passe = ? WHERE id_utilisateur = ?");
        $st->execute($data);
    }
}
