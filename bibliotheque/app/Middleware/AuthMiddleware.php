<?php
// app/Middleware/AuthMiddleware.php

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AuthMiddleware
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        if (!$this->session->get('utilisateur_id')) {
            $this->app->response()->header('Content-Type', 'application/json');
            $this->app->halt(
                401,
                json_encode(['erreur' => 'Non authentifié'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            );
        }
    }
}