<?php
namespace app\utils;

use Flight;

class Mailer {
    public static function envoyerVerification($email, $lien){
        $sujet = 'Confirmez votre adresse e-mail';
        $message = "Bonjour,\n\nConfirmez votre adresse en ouvrant ce lien :\n$lien\n\nCe lien expire dans 24 heures.";
        $from = Flight::get('config')['mail_from'] ?? 'no-reply@flotte.mg';
        $headers = "From: $from\r\nContent-Type: text/plain; charset=UTF-8";

        $envoye = @mail($email, $sujet, $message, $headers);

        if (!$envoye) {
            // Fallback dev : le lien est écrit dans un log local (hors public/)
            $log = __DIR__ . '/../mail.log';
            file_put_contents($log, date('c') . " | $email | $lien\n", FILE_APPEND);
        }
        return $envoye;
    }
}