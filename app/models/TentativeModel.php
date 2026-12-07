<?php
namespace app\models;


class TentativeModel{

    private $db;

    public function __construct($db){
        $this->db = $db;
    }

    public function compterEchecsRecents($email, $ip, $minute=1){
        $st = $this->db->prepare(
        "SELECT COUNT(*) AS total FROM tentative_connexion 
        WHERE email = ? AND adresse_ip = ? AND succes = FALSE AND date_tentative > datetime('now', 'localtime', ?)");
        $st->execute([$email, $ip, "-" . (int) $minute . " minutes"]);
        return (int) $st->fetch()['total'];
    }

    public function enregistrer($email, $ip, $succes){
        $st = $this->db->prepare("INSERT INTO tentative_connexion(email, adresse_ip, succes) VALUES (?,?,?)");
        $st->execute([$email, $ip, $succes ? 1 : 0]);
    }

    public function reinitialiser($email){
        $st = $this->db->prepare("DELETE FROM tentative_connexion WHERE email = ?");
        $st->execute([$email]);
    }

    public function purger($heures=24){
        $st = $this->db->prepare("DELETE FROM tentative_connexion WHERE date_tentative < datetime('now', 'localtime', ?)");
        $st->execute(["-" . (int) $heures . " hours"]);
    }
}