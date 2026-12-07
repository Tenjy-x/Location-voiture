<?php

use app\controllers\AdminController;
use app\controllers\CalendrierController;
use app\controllers\LoginController;
use app\controllers\ReservationController;
use app\controllers\VehiculeController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) use ($app) {

	$router->get('/', function () use ($app) {
		$app->redirect('/vehicules');
	});

	// Connexion / déconnexion
	$router->get('/login', [LoginController::class, 'afficher']);
	$router->post('/login', [LoginController::class, 'connexion']);
	$router->post('/inscription', [LoginController::class, 'inscription']);
	$router->get('/inscription-page', [LoginController::class, 'inscriptionPage']);
	$router->get('/logout', [LoginController::class, 'deconnexion']);

	// Véhicules
	$router->get('/vehicules', [VehiculeController::class, 'liste']);
	$router->get('/vehicules/ajouter', [VehiculeController::class, 'formulaire']);
	$router->post('/vehicules/ajouter', [VehiculeController::class, 'enregistrer']);
	$router->get('/vehicules/@id:[0-9]+', [VehiculeController::class, 'detail']);
	$router->get('/vehicules/@id:[0-9]+/modifier', [VehiculeController::class, 'formulaire']);
	$router->post('/vehicules/@id:[0-9]+/modifier', [VehiculeController::class, 'enregistrer']);

	// Réservations
	$router->get('/reservations/nouvelle', [ReservationController::class, 'formulaire']);
	$router->post('/reservations/nouvelle', [ReservationController::class, 'creer']);
	$router->get('/mes-reservations', [ReservationController::class, 'mesReservations']);
	$router->get('/reservations', [ReservationController::class, 'toutesReservations']);
	$router->post('/reservations/@id:[0-9]+/annuler', [ReservationController::class, 'annuler']);
	$router->post('/reservations/@id:[0-9]+/terminer', [ReservationController::class, 'terminer']);

	// Calendrier
	$router->get('/calendrier', [CalendrierController::class, 'afficher']);

	// Administration
	$router->get('/admin/utilisateurs', [AdminController::class, 'utilisateurs']);
	$router->post('/admin/utilisateurs/@id:[0-9]+/role', [AdminController::class, 'changerRole']);

}, [SecurityHeadersMiddleware::class]);

// Page 404 pour toute adresse inconnue
$app->map('notFound', function () use ($app) {
	$app->halt(404, $app->view()->fetch('Modal', ['page' => '404']));
});
