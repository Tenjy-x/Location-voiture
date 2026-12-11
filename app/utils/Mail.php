<?php
namespace app\utils;

// Envoi d'e-mail simulé : le message est écrit dans app/log/mails.log
class Mail {

    public static function fichier() {
        return __DIR__ . '/../log/mails.log';
    }

    public static function envoyer($destinataire, $sujet, $message) {
        $texte = "==================================================\n"
               . "Date    : " . date('d/m/Y H:i:s') . "\n"
               . "À       : " . $destinataire . "\n"
               . "Sujet   : " . $sujet . "\n"
               . "--------------------------------------------------\n"
               . $message . "\n\n";
        file_put_contents(self::fichier(), $texte, FILE_APPEND | LOCK_EX);
    }
}
