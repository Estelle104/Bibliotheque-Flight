<?php
// app/Controller/AuthController.php

namespace App\Controller;

use Flight;

class AuthController
{
    // POST /login
    public function login()
    {
        $data = Flight::request()->data->getData();
        $email = $data['email'] ?? '';
        $motDePasse = $data['mdp'] ?? '';

        $pdo = Flight::db();
        $stmt = $pdo->prepare('SELECT * FROM utilisateur WHERE email = ?');
        $stmt->execute([$email]);
        $utilisateur = $stmt->fetch();

        // Vérification du mot de passe HASHÉ (jamais en clair)
        if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mdp'])) {
            // Message d'erreur VOLONTAIREMENT vague (piège n°3 du PDF)
            Flight::json(['erreur' => 'Identifiants incorrects'], 401);
            return;
        }

        session_start();
        $_SESSION['utilisateur_id'] = $utilisateur['id'];
        $_SESSION['utilisateur_role'] = $utilisateur['id_role']; // pour l'autorisation

        Flight::json(['message' => 'Connecté', 'utilisateur' => $utilisateur['nom']]);
    }

    // POST /logout
    public function logout()
    {
        session_start();
        session_destroy();
        Flight::json(['message' => 'Déconnecté']);
    }
}