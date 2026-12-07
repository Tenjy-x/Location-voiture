<?php
namespace app\models;

class TypeVehiculeModel {
    private $db;

    public function __construct($db) {
        $this->db = $db;
    }

    public function getAllTypes() {
        $st = $this->db->prepare("SELECT * FROM type_vehicule ORDER BY nom_type");
        $st->execute();
        return $st->fetchAll();
    }
}
