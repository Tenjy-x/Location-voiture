<?php
namespace app\models;

class VerificationEmailModel{
    private $db;

    public function __construct($db){
        $this->db = $db;
    }

    public function creer($id_utilisateur, $emailCible, $dureeHeures = 24){
        $jeton = bin2hex(random_bytes(32));
        $hash = hash('sha256', $jeton);
        $expiration = date('Y-m-d H:i:s', time() + $dureeHeures * 3600);

        $this->db->prepare("UPDATE verification_email SET date_utilisation = datetime('now', 'localtime') WHERE id_utilisateur = ? AND date_utilisation IS NULL")->execute([$id_utilisateur]);

        $st = $this->db->prepare("INSERT INTO verification_email(id_utilisateur, email_cible, jeton_hash, date_expiration) VALUES (?,?,?,?)");
        $st->execute([$id_utilisateur, $emailCible, $hash, $expiration]);
        return $jeton;
    }

    public function trouverValide($jetonBrut){
        $hash = hash('sha256', $jetonBrut);
        $st = $this->db->prepare("SELECT * FROM verification_email
                                  WHERE jeton_hash = ? AND date_utilisation IS NULL
                                    AND date_expiration > datetime('now', 'localtime')");
        $st->execute([$hash]);
        return $st->fetch() ?: null;
    }

    public function marquerUtilise($idVerification){
        $st = $this->db->prepare("UPDATE verification_email SET date_utilisation = datetime('now', 'localtime') WHERE id_verification = ?");
        $st->execute([$idVerification]);
    }
}