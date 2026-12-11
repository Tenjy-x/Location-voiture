<?php
namespace app\utils;

/*
 * Envoi d'e-mail SIMULÉ
 * Au lieu d'envoyer un vrai e-mail (il faudrait un serveur SMTP), on écrit le message
 * à la fin du fichier app/log/mails.log. On ouvre ce fichier pour "lire" l'e-mail reçu.
 */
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
