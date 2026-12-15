<?php

use app\controllers\AdminController;
use app\controllers\CalendrierController;
use app\controllers\CorbeilleController;
use app\controllers\JournalController;
use app\controllers\LoginController;
use app\controllers\MotDePasseController;
use app\controllers\VerificationEmailController;
use app\controllers\ProfilController;
use app\controllers\ReservationController;
use app\controllers\VehiculeController;
use app\middlewares\SecurityHeadersMiddleware;
use app\controllers\DashboardController;
use app\api\Reponse;
use app\utils\Auth;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

$router->group('', function (Router $router) use ($app) {

	$router->get('/', function () use ($app) {
		$utilisateur = Auth::utilisateur();
		if (($utilisateur && $utilisateur['role'] === 'admin')) {
			$app->redirect('/tableau-de-bord');
		}else {
			$app->redirect('/vehicules');
		}
	});
	
	$router->get('/tableau-de-bord', [DashboardController::class, 'afficher']);
	// Connexion / déconnexion
	$router->get('/login', [LoginController::class, 'afficher']);
	$router->post('/login', [LoginController::class, 'connexion']);
	$router->post('/inscription', [LoginController::class, 'inscription']);
	$router->get('/inscription-page', [LoginController::class, 'inscriptionPage']);


	// Mot de passe oublié
	$router->get('/mot-de-passe-oublie', [MotDePasseController::class, 'afficherDemande']);
	$router->post('/mot-de-passe-oublie', [MotDePasseController::class, 'demander']);
	$router->get('/reinitialiser', [MotDePasseController::class, 'afficherReinitialisation']);
	$router->post('/reinitialiser', [MotDePasseController::class, 'reinitialiser']);

	// Vérification e-mail
	$router->get('/verification-email', [VerificationEmailController::class, 'verifier']);
	$router->get('/logout', [LoginController::class, 'deconnexion']);

	// Véhicules
	$router->get('/vehicules', [VehiculeController::class, 'liste']);
	$router->get('/vehicules/ajouter', [VehiculeController::class, 'formulaire']);
	$router->post('/vehicules/ajouter', [VehiculeController::class, 'enregistrer']);
	$router->get('/vehicules/@id:[0-9]+', [VehiculeController::class, 'detail']);
	$router->get('/vehicules/@id:[0-9]+/modifier', [VehiculeController::class, 'formulaire']);
	$router->post('/vehicules/@id:[0-9]+/modifier', [VehiculeController::class, 'enregistrer']);
	$router->get('/vehicules/@id:[0-9]+/supprimer', [VehiculeController::class, 'confirmerSuppression']);
	$router->post('/vehicules/@id:[0-9]+/supprimer', [VehiculeController::class, 'supprimer']);
	$router->get('/vehicules/@id:[0-9]+/supprimer-definitif', [VehiculeController::class, 'confirmerSuppressionDefinitive']);
	$router->post('/vehicules/@id:[0-9]+/supprimer-definitif', [VehiculeController::class, 'supprimerDefinitivement']);

	// Réservations
	$router->get('/reservations/nouvelle', [ReservationController::class, 'formulaire']);
	$router->post('/reservations/nouvelle', [ReservationController::class, 'creer']);
	$router->get('/mes-reservations', [ReservationController::class, 'mesReservations']);
	$router->get('/reservations', [ReservationController::class, 'toutesReservations']);
	$router->post('/reservations/@id:[0-9]+/annuler', [ReservationController::class, 'annuler']);
	$router->get('/reservations/@id:[0-9]+', [ReservationController::class, 'detail']);
	$router->post('/reservations/@id:[0-9]+/vehicules', [ReservationController::class, 'ajouterVehicule']);
	$router->post('/reservations/@id:[0-9]+/lignes/@ligne:[0-9]+/retirer', [ReservationController::class, 'retirerVehicule']);
	$router->post('/reservations/@id:[0-9]+/lignes/@ligne:[0-9]+/rendre', [ReservationController::class, 'rendreVehicule']);
	$router->post('/reservations/@id:[0-9]+/valider', [ReservationController::class , 'valider']);
	$router->post('/reservations/@id:[0-9]+/refuser', [ReservationController::class , 'refuser']);


	// Profil
	$router->get('/profil', [ProfilController::class, 'afficher']);
	$router->post('/profil', [ProfilController::class, 'modifierInfos']);
	$router->post('/profil/mot-de-passe', [ProfilController::class, 'changerMotDePasse']);
	$router->post('/profil/preferences', [ProfilController::class, 'modifierPreferences']);

	// Calendrier
	$router->get('/calendrier', [CalendrierController::class, 'afficher']);

	// Administration
	$router->get('/admin/utilisateurs', [AdminController::class, 'utilisateurs']);
	$router->get('/admin/utilisateurs/@id:[0-9]+', [AdminController::class, 'detail']);
	$router->post('/admin/utilisateurs/@id:[0-9]+/role', [AdminController::class, 'changerRole']);
	$router->post('/admin/utilisateurs/@id:[0-9]+/desactiver', [AdminController::class, 'desactiver']);
	$router->post('/admin/utilisateurs/@id:[0-9]+/reactiver', [AdminController::class, 'reactiver']);
	$router->get('/admin/journal', [JournalController::class, 'afficher']);

	// Corbeille
	$router->get('/corbeille', [CorbeilleController::class, 'afficher']);
	$router->post('/corbeille/vehicules/@id:[0-9]+/restaurer', [CorbeilleController::class, 'restaurerVehicule']);
	$router->post('/corbeille/vehicules/@id:[0-9]+/supprimer', [CorbeilleController::class, 'supprimerVehicule']);
	$router->post('/corbeille/utilisateurs/@id:[0-9]+/restaurer', [CorbeilleController::class, 'restaurerUtilisateur']);
	$router->post('/corbeille/utilisateurs/@id:[0-9]+/supprimer', [CorbeilleController::class, 'supprimerUtilisateur']);

}, [SecurityHeadersMiddleware::class]);

require __DIR__ . '/../api/routes.php';

// Adresse inconnue : page 404
$app->map('notFound', function () use ($app) {
	$app->halt(404, $app->view()->fetch('Modal', ['page' => '404']));
});

Flight::map('notFound', function () {
    if (str_starts_with(Flight::request()->url, '/api')) {
        Reponse::erreur('Route introuvable', 404);
    } else {
        // page 404 HTML existante
    }
});
