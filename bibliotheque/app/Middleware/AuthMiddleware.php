<?php
// app/Middleware/AuthMiddleware.php

namespace App\Middleware;

use Flight;

class AuthMiddleware
{
    public function before(array $params): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['utilisateur_id'])) {
            Flight::json(['erreur' => 'Non authentifié'], 401);
            Flight::stop();   // stoppe l'exécution de la route
        }
    }
}