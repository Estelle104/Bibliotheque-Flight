<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use flight\Engine;

/**
 * Welcome page controller — canonical controller example for the skeleton.
 *
 * No Flight:: facade. No $_ENV. Inject what you need.
 */
class HomeController
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Config $config)
    {
        $this->app = $app;
        $this->config = $config;
    }

    public function index(): void
    {
        $this->app->render('welcome', [
            'message' => 'Bienvenue dans votre bibliothèque',
            'env' => $this->config->env(),
            'debug' => $this->config->isDebug(),
        ]);
    }

    public function hello(): void
    {
        $this->app->render('hello', [
            'name' => 'hello',
        ]);
    }

    public function library(): void
    {
        $this->app->render('library/index', [
            'env' => $this->config->env(),
        ]);
    }

    public function admin(): void
    {
        $this->app->render('dashboard/admin');
    }

    public function responsable(): void
    {
        $this->app->render('dashboard/responsable');
    }

    public function members(): void
    {
        $this->app->render('dashboard/membres');
    }

    public function adminResource(string $resource): void
    {
        $resources = [
            'livres' => ['title' => 'Gestion des livres', 'endpoint' => 'livres', 'fields' => ['nom', 'id_auteur', 'date_publication', 'id_type_livre']],
            'auteurs' => ['title' => 'Gestion des auteurs', 'endpoint' => 'auteurs', 'fields' => ['nom', 'prenom']],
            'responsables' => ['title' => 'Gestion des utilisateurs', 'endpoint' => 'api/admin/responsables', 'fields' => ['nom', 'prenom', 'email', 'mdp', 'id_role']],
        ];
        if (!isset($resources[$resource])) {
            $this->app->notFound();
            return;
        }
        $this->app->render('dashboard/resource', ['resource' => $resources[$resource]]);
    }

    public function books(): void { $this->adminResource('livres'); }
    public function authors(): void { $this->adminResource('auteurs'); }
    public function users(): void { $this->adminResource('responsables'); }
}
