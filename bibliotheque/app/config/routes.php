<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\AuthController;
use App\Controller\AuteurController;
use App\Controller\LivreController;
use App\Controller\MembreController;
use App\Controller\EmpruntController;
use App\Controller\ResponsableController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/hello', [HomeController::class, 'hello']);

    // Interface de consultation des données déjà disponibles dans l'API.
    $router->get('/bibliotheque', [HomeController::class, 'library']);

    // Routes auth (accessibles sans être connecté)
    $router->post('/login',  [AuthController::class, 'login']);
    $router->get('/login',   [AuthController::class, 'form']);
    $router->post('/logout', [AuthController::class, 'logout']);

    $router->group('', function (Router $router) {
        $router->get('/admin', [HomeController::class, 'admin']);
        $router->get('/admin/membres', [HomeController::class, 'members']);
    }, [AuthMiddleware::class, RoleMiddleware::class]);
    $router->group('', function (Router $router) {
        $router->get('/responsable', [HomeController::class, 'responsable']);
    }, [AuthMiddleware::class]);

    // Tout ce qui suit nécessite une connexion ET une base active
    if (DatabaseFactory::isEnabled($config)) {

        // ----- LIVRES -----
        $router->group('/livres', function (Router $router) {
            $router->get('',            [LivreController::class, 'index']);
            $router->get('/@id:[0-9]+', [LivreController::class, 'show']);
        });
        $router->group('/livres', function (Router $router) {
            $router->post('',           [LivreController::class, 'store']);
            $router->put('/@id:[0-9]+', [LivreController::class, 'update']);
            $router->delete('/@id:[0-9]+', [LivreController::class, 'destroy']);
        }, [AuthMiddleware::class]);

        // ----- AUTEURS -----
        $router->group('/auteurs', function (Router $router) {
            $router->get('',            [AuteurController::class, 'index']);
            $router->get('/@id:[0-9]+', [AuteurController::class, 'show']);
        });
        $router->group('/auteurs', function (Router $router) {
            $router->post('',           [AuteurController::class, 'store']);
            $router->put('/@id:[0-9]+', [AuteurController::class, 'update']);
            $router->delete('/@id:[0-9]+', [AuteurController::class, 'destroy']);
        }, [AuthMiddleware::class]);

        // ----- MEMBRES -----
        $router->group('/membres', function (Router $router) {
            $router->get('',            [MembreController::class, 'index']);
            $router->get('/@id:[0-9]+', [MembreController::class, 'show']);
        });
        $router->group('/membres', function (Router $router) {
            $router->post('',           [MembreController::class, 'store']);
            $router->put('/@id:[0-9]+', [MembreController::class, 'update']);
            $router->delete('/@id:[0-9]+', [MembreController::class, 'destroy']);
        }, [AuthMiddleware::class]);

        // ----- EMPRUNTS -----
        $router->group('/emprunts', function (Router $router) {
            $router->get('',                    [EmpruntController::class, 'index']);
        });
        $router->group('/emprunts', function (Router $router) {
            $router->post('',                   [EmpruntController::class, 'store']);
            $router->post('/@id:[0-9]+/retour', [EmpruntController::class, 'retour']);
        }, [AuthMiddleware::class]);

        // ----- API (dashboard, listes, etc.) -----
        $router->group('/api', function (Router $router) {
            $router->get('/dashboard/retards', [EmpruntController::class, 'retards']);

            // CRUD admin uniquement
            $router->group('/admin', function (Router $router) {
                $router->group('/responsables', function (Router $router) {
                    $router->get('',            [ResponsableController::class, 'index']);
                    $router->get('/@id:[0-9]+', [ResponsableController::class, 'show']);
                    $router->post('',           [ResponsableController::class, 'store']);
                    $router->put('/@id:[0-9]+', [ResponsableController::class, 'update']);
                    $router->delete('/@id:[0-9]+', [ResponsableController::class, 'destroy']);
                });
            }, [RoleMiddleware::class]);
            }, [AuthMiddleware::class]);
    }
}, [SecurityHeadersMiddleware::class]);
