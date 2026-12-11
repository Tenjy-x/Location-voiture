<?php
namespace app\utils;

// Un JWT a trois parties : header.payload.signature
// La signature prouve que personne n'a modifié le jeton.
class Jwt {
    const HEADER = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9'; // {"alg":"HS256","typ":"JWT"} en base64

    public static function creer($donnees, $secret) {
        $payload = rtrim(strtr(base64_encode(json_encode($donnees)), '+/', '-_'), '=');
        return self::HEADER . '.' . $payload . '.' . self::signer($payload, $secret);
    }

    // Renvoie les données du jeton, ou null s'il est faux ou expiré
    public static function lire($jeton, $secret) {
        $parties = explode('.', $jeton);
        if (count($parties) !== 3 || $parties[2] !== self::signer($parties[1], $secret)) {
            return null; // jeton modifié
        }
        $donnees = json_decode(base64_decode(strtr($parties[1], '-_', '+/')), true);
        if (empty($donnees['exp']) || $donnees['exp'] < time()) {
            return null; // expiré
        }
        return $donnees;
    }

    private static function signer($payload, $secret) {
        $signature = hash_hmac('sha256', self::HEADER . '.' . $payload, $secret, true);
        return rtrim(strtr(base64_encode($signature), '+/', '-_'), '=');
    }
}
