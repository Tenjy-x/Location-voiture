<?php
namespace app\utils;

class Tarif{
    public static function nombreJours($debut, $fin){
        $secondes = strtotime($fin) - strtotime($debut);
        return $secondes <= 0 ? 0 : max(1, (int) ceil($secondes / 86400));
    }

    // Alias utilisé dans certaines vues
    public static function nbJours($debut, $fin){
        return self::nombreJours($debut, $fin);
    }

    public static function total($debut, $fin, $prixJour){
        return self::nombreJours($debut, $fin) * (int) $prixJour;
    }

    public static function formater($montant){
        return number_format((int) $montant, 0, ',', ' ') . ' Ar';
    }
}