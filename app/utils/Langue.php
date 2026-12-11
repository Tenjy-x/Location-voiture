<?php
namespace app\utils;

// Les textes traduits sont dans app/lang/fr.php et app/lang/en.php
class Langue {
    private static $code = 'fr';
    private static $textes = null;

    public static function charger($code) {
        if (!in_array($code, ['fr', 'en'])) {
            $code = 'fr';
        }
        self::$code = $code;
        self::$textes = require __DIR__ . '/../lang/' . $code . '.php';
    }

    public static function code() {
        return self::$code;
    }

    // Si la traduction manque, on affiche la clé pour la repérer
    public static function t($cle) {
        if (self::$textes === null) {
            self::charger('fr');
        }
        return self::$textes[$cle] ?? $cle;
    }
}
