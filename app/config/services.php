<?php

use flight\Engine;
use flight\database\PdoWrapper;
use flight\debug\database\PdoQueryCapture;
use flight\debug\tracy\TracyExtensionLoader;
use Tracy\Debugger;

/**
 * @var array  $config
 * @var Engine $app
 */

// La config est lisible partout avec Flight::get('config')
$app->set('config', $config);

// Tracy : affichage des erreurs pendant le développement
Debugger::enable();
Debugger::$logDirectory = __DIR__ . $ds . '..' . $ds . 'log';
Debugger::$strictMode = true;
if (Debugger::$showBar === true && php_sapi_name() !== 'cli') {
	(new TracyExtensionLoader($app));
}

// Base SQLite : un seul fichier
$dsn = 'sqlite:' . $config['database']['file_path'];

$pdoClass = Debugger::$showBar === true ? PdoQueryCapture::class : PdoWrapper::class;
$app->register('db', $pdoClass, [
	$dsn,
	null,
	null,
	[
		PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
		PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
	],
], function (PDO $pdo) {
	// SQLite ne vérifie les clés étrangères que si on le demande
	$pdo->exec('PRAGMA foreign_keys = ON');
});
