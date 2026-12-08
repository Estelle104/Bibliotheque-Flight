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
use App\Controller\AdminController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [AuthController::class, 'home']);
    $router->get('/hello', [HomeController::class, 'hello']);

    // Interface de consultation des données déjà disponibles dans l'API.
    $router->get('/bibliotheque', [HomeController::class, 'library']);

    // Routes auth (accessibles sans être connecté)
    $router->get('/login',   [AuthController::class, 'form']);
    $router->group('', function (Router $router) {
        $router->post('/login',  [AuthController::class, 'login']);
        $router->post('/logout', [AuthController::class, 'logout']);
    }, [CsrfMiddleware::class]);

    // Routes pour l'inscription

    $router->group('', function (Router $router) {
        $router->get('/admin', [HomeController::class, 'admin']);
        $router->get('/admin/membres', [HomeController::class, 'members']);
        $router->get('/admin/livres', [HomeController::class, 'books']);
        $router->get('/admin/auteurs', [HomeController::class, 'authors']);
        $router->get('/admin/responsables', [HomeController::class, 'users']);
    }, [AuthMiddleware::class, RoleMiddleware::class]);
    $router->group('', function (Router $router) {
        $router->get('/responsable', [HomeController::class, 'responsable']);
    }, [AuthMiddleware::class]);

    // Tout ce qui suit nécessite une connexion ET une base active
    if (DatabaseFactory::isEnabled($config)) {
        $router->group('', function (Router $router) {
            $router->get('/responsable/emprunts/nouveau', [EmpruntController::class, 'responsableNouveau']);
            $router->get('/responsable/emprunts/retards', [EmpruntController::class, 'responsableRetards']);
            $router->get('/responsable/emprunts/historique', [EmpruntController::class, 'responsableHistorique']);
            $router->get('/responsable/emprunts', [EmpruntController::class, 'responsableInterface']);
        }, [AuthMiddleware::class]);
        $router->group('', function (Router $router) {
            $router->get('/admin/retards', [AdminController::class, 'retardsPage']);
            $router->get('/admin/parametres', [AdminController::class, 'retardSettingsPage']);
        }, [AuthMiddleware::class, RoleMiddleware::class]);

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
        }, [AuthMiddleware::class, CsrfMiddleware::class]);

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
                $router->group('', function (Router $router) {
                    $router->post('/config-retard', [AdminController::class, 'updateRetardConfiguration']);
                }, [CsrfMiddleware::class]);
            }, [RoleMiddleware::class]);
        }, [AuthMiddleware::class]);
    }
}, [SecurityHeadersMiddleware::class]);
