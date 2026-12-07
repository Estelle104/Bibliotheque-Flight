<?php
// app/Middleware/RoleMiddleware.php

namespace App\Middleware;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class RoleMiddleware
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        $stmt = $this->db->prepare('SELECT id FROM role_utilisateur WHERE libelle = ?');
        $stmt->execute(['admin']);
        $role = $stmt->fetch();

        if (!$role || (int) $this->session->get('utilisateur_role') !== (int) $role['id']) {
            $this->app->response()->header('Content-Type', 'application/json');
            $this->app->halt(
                403,
                json_encode(['erreur' => 'Accès interdit'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            );
        }
    }
}