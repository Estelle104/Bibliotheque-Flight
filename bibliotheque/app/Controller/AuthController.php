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

    public function inscription($nom, $prenom, $email, $mdp){
        $message = "";
        $stmt = $this->db->prepare('INSERT INTO utilisateur (nom, prenom, email,mdp, id_role) VALUES (?,?,?,?)');
        if(isset($nom) && isset($prenom) && isset($email) && isset($mdp)){
            $stmt->execute([$nom, $prenom, $email, password_hash($mdp, PASSWORD_DEFAULT), 2]);
            $id_utilisateurs = (int) $this->db->lastInsertId();
            $message = "Utilisateur " . $nom ."avec id = ". $id_utilisateurs ." crée avecsucces ";
        }
        else{
            $message = "Veuillez remplir tous les champs";
        }
        return $message;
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
            if (str_contains($this->app->request()->header('Accept'), 'text/html')) {
                $this->app->render('auth/login', ['erreur' => 'Identifiants incorrects']);
                return;
            }
            $this->app->json(['erreur' => 'Identifiants incorrects'], 401);
            return;
        }

        $this->session->regenerate();
        $this->session->set('utilisateur_id', (int) $utilisateur['id']);
        $this->session->set('utilisateur_role', (int) $utilisateur['id_role']);
        $this->session->commit();

        if (str_contains($this->app->request()->header('Accept'), 'text/html')) {
            $this->app->redirect((int) $utilisateur['id_role'] === 1 ? '/admin' : '/responsable');
            return;
        }

        $this->app->json([
            'message' => 'Connecté',
            'utilisateur' => $utilisateur['nom'],
        ]);
    }

    public function form(): void
    {
        $this->app->render('auth/login', ['erreur' => null]);
    }

    public function home(): void
    {
        if (!$this->session->get('utilisateur_id')) {
            $this->form();
            return;
        }

        $roleId = filter_var($this->session->get('utilisateur_role'), FILTER_VALIDATE_INT);
        if ($roleId === 1) {
            $this->app->redirect('/admin');
            return;
        }
        if ($roleId === 2) {
            $this->app->redirect('/responsable');
            return;
        }

        $this->session->clear();
        $this->session->commit();
        $this->form();
    }

    // POST /logout
    public function logout(): void
    {
        $this->session->clear();
        $this->session->commit();

        if (str_contains($this->app->request()->header('Accept'), 'text/html')) {
            $this->app->redirect('/');
            return;
        }

        $this->app->json(['message' => 'Déconnecté']);
    }
}
