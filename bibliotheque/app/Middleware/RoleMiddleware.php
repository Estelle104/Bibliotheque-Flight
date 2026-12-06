<?php
// app/Middleware/RoleMiddleware.php

namespace App\Middleware;

use Flight;

class RoleMiddleware
{
    public function before(array $params): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // On récupère l'id du rôle admin
        $pdo = Flight::db();
        $stmt = $pdo->prepare('SELECT id FROM role_utilisateur WHERE libelle = ?');
        $stmt->execute(['admin']);
        $roleAdminId = (int)$stmt->fetch()['id'];

        if (($_SESSION['utilisateur_role'] ?? null) !== $roleAdminId) {
            Flight::json(['erreur' => 'Accès interdit'], 403);
            Flight::stop();
        }
    }
}