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
use app\utils\Auth;
use app\api\Reponse;
use app\api\v1\ReservationControllerV1;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

Flight::group('/api/v1' , function (){
    Flight::route('GET /reservations' ,  [ReservationControllerV1::class, 'lister']);
    Flight::route('GET /reservations/@id',  [ReservationControllerV1::class, 'lire']);
});

