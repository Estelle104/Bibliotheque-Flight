<?php
// app/Controller/AuthController.php

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AuthController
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

    // POST /login
    public function login(): void
    {
        $data = $this->app->request()->data->getData();
        $email = trim((string) ($data['email'] ?? ''));
        $motDePasse = (string) ($data['mdp'] ?? '');

        $stmt = $this->db->prepare(
            'SELECT id, nom, prenom, email, mdp, id_role FROM utilisateur WHERE email = ?'
        );
        $stmt->execute([$email]);
        $utilisateur = $stmt->fetch();

        if (!$utilisateur || !password_verify($motDePasse, $utilisateur['mdp'])) {
            $this->app->json(['erreur' => 'Identifiants incorrects'], 401);
            return;
        }

        $this->session->regenerate();
        $this->session->set('utilisateur_id', (int) $utilisateur['id']);
        $this->session->set('utilisateur_role', (int) $utilisateur['id_role']);
        $this->session->commit();

        $this->app->json([
            'message' => 'Connecté',
            'utilisateur' => $utilisateur['nom'],
        ]);
    }

    // POST /logout
    public function logout(): void
    {
        $this->session->clear();
        $this->session->commit();
        $this->app->json(['message' => 'Déconnecté']);
    }

    public function showLogin(): void
    {
        $this->app->render('login.php');
    }
}
