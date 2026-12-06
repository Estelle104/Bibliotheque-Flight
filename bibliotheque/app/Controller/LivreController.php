<?php
// app/Controller/LivreController.php

namespace App\Controller;

use Flight;

class LivreController
{
    // GET /livres
    public function index()
    {
        $pdo = Flight::db();
        $q = $_GET['q'] ?? '';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $parpage = 10;
        $offset = ($page - 1) * $parpage;

        $stmt = $pdo->query('
            SELECT l.*, a.nom AS auteur_nom, a.prenom AS auteur_prenom, t.libelle AS type_libelle
            FROM livre l
            JOIN auteur a ON a.id = l.id_auteur
            JOIN type_livre t ON t.id = l.id_type_livre
            WHERE 1=1
        ');

        $params = [];
        if ($q !== '') {
            $stmt .= ' AND (l.nom LIKE ? OR l.description LIKE ? OR a.nom LIKE ? OR a.prenom LIKE ?)';

            $params[] = "%$q%";
            $params[] = "%$q%";
            $params[] = "%$q%";
            $params[] = "%$q%";
        }

        $stmt .= ' ORDER BY l.nom ASC LIMIT ? OFFSET ?';
        $params[] = $parpage;
        $params[] = $offset;

        $stmt = $pdo->prepare($stmt);
        $stmt->execute($params);

        Flight::json([
            'livres' => $stmt->fetchAll(),
            'page' => $page,
            'parpage' => $parpage,
        ]);
    }

     public function show($id)
    {
        $pdo = Flight::db();
        $stmt = $pdo->prepare('
            SELECT l.*, a.nom AS auteur_nom, a.prenom AS auteur_prenom,
                   t.libelle AS type_libelle
            FROM livre l
            JOIN auteur a ON a.id = l.id_auteur
            JOIN type_livre t ON t.id = l.id_type_livre
            WHERE l.id = ?
        ');
        $stmt->execute([$id]);
        $livre = $stmt->fetch();

        if (!$livre) {
            Flight::json(['erreur' => 'Livre introuvable'], 404);
            return;
        }

        Flight::json($livre);
    }

    // POST /livres
    public function store()
    {
        $data = Flight::request()->data->getData();

        // Validation serveur (Besoin 6)
        $erreurs = [];
        if (empty($data['nom']))               $erreurs[] = 'Le nom est obligatoire.';
        if (empty($data['id_auteur']))         $erreurs[] = "L'auteur est obligatoire.";
        if (empty($data['id_type_livre']))     $erreurs[] = 'Le type est obligatoire.';

        if ($erreurs) {
            Flight::json(['erreurs' => $erreurs], 422);
            return;
        }

        $pdo = Flight::db();

        $stmt = $pdo->prepare('SELECT id FROM auteur WHERE id = ?');
        $stmt->execute([$data['id_auteur']]);
        if (!$stmt->fetch()) {
            Flight::json(['erreur' => 'Auteur inexistant'], 404);
            return;
        }

        $stmt = $pdo->prepare('
            INSERT INTO livre (nom, id_auteur, date_publication, id_type_livre, est_disponible)
            VALUES (?, ?, ?, ?, 1)
        ');
        $stmt->execute([
            $data['nom'],
            $data['id_auteur'],
            $data['date_publication'] ?? null,
            $data['id_type_livre'],
        ]);

        Flight::json(['message' => 'Livre créé', 'id' => $pdo->lastInsertId()], 201);
    }
}