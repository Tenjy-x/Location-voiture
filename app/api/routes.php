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
use app\api\v2\ReservationControllerV2;
use app\api\DeprecationMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */

Flight::group('/api/v1' , function (){
    Flight::route('GET /reservations' ,  [ReservationControllerV1::class, 'lister']);
    Flight::route('GET /reservations/@id',  [ReservationControllerV1::class, 'lire']);
    Flight::route('POST /reservations' , [ReservationControllerV1::class, 'creer']);
    Flight::route('PUT /reservations/@id:[0-9]+' , [ReservationControllerV1::class, 'modifier']);
    Flight::route('DELETE /reservations/@id:[0-9]+' , [ReservationControllerV1::class, 'supprimer']);
}, [new DeprecationMiddleware()]);

// Version 2 : nouveau format, même modèle
Flight::group('/api/v2', function () {
    Flight::route('GET /reservations', [ReservationControllerV2::class, 'lister']);
    Flight::route('GET /reservations/@id:[0-9]+', [ReservationControllerV2::class, 'lire']);
    Flight::route('POST /reservations', [ReservationControllerV2::class, 'creer']);
});

