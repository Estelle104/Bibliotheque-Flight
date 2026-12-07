<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;

class AuteurController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $query = $this->app->request()->query->getData();
        $search = trim((string) ($query['q'] ?? ''));
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = 20;
        $where = '';
        $params = [];

        if ($search !== '') {
            $where = 'WHERE nom LIKE ? OR prenom LIKE ?';
            $params = ['%' . $search . '%', '%' . $search . '%'];
        }

        $count = $this->db->prepare('SELECT COUNT(*) FROM auteur ' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            'SELECT id, nom, prenom FROM auteur ' . $where
            . ' ORDER BY nom, prenom LIMIT ? OFFSET ?'
        );
        $stmt->execute(array_merge($params, [$perPage, ($page - 1) * $perPage]));

        $this->app->json([
            'auteurs' => $stmt->fetchAll(),
            'page' => $page,
            'parpage' => $perPage,
            'total' => $total,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $stmt = $this->db->prepare('SELECT id, nom, prenom FROM auteur WHERE id = ?');
        $stmt->execute([(int) $id]);
        $auteur = $stmt->fetch();

        if (!$auteur) {
            $this->app->json(['erreur' => 'Auteur introuvable'], 404);
            return;
        }

        $this->app->json($auteur);
    }

    public function store(): void
    {
        $data = $this->app->request()->data->getData();
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));

        if ($nom === '' || $prenom === '') {
            $this->app->json(['erreur' => 'Le nom et le prénom sont obligatoires.'], 422);
            return;
        }

        $stmt = $this->db->prepare('INSERT INTO auteur (nom, prenom) VALUES (?, ?)');
        $stmt->execute([$nom, $prenom]);

        $this->app->json(['message' => 'Auteur créé', 'id' => (int) $this->db->lastInsertId()], 201);
    }

    /**
     * @param string|int $id
     */
    public function update($id): void
    {
        $data = $this->app->request()->data->getData();
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));

        if ($nom === '' || $prenom === '') {
            $this->app->json(['erreur' => 'Le nom et le prénom sont obligatoires.'], 422);
            return;
        }

        $stmt = $this->db->prepare('UPDATE auteur SET nom = ?, prenom = ? WHERE id = ?');
        $stmt->execute([$nom, $prenom, (int) $id]);

        if ($stmt->rowCount() === 0 && !$this->exists((int) $id)) {
            $this->app->json(['erreur' => 'Auteur introuvable'], 404);
            return;
        }

        $this->app->json(['message' => 'Auteur modifié']);
    }

    /**
     * @param string|int $id
     */
    public function destroy($id): void
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM auteur WHERE id = ?');
            $stmt->execute([(int) $id]);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $this->app->json(['erreur' => 'Cet auteur est associé à un livre et ne peut pas être supprimé.'], 409);
            return;
        }

        if ($stmt->rowCount() === 0) {
            $this->app->json(['erreur' => 'Auteur introuvable'], 404);
            return;
        }

        $this->app->json(['message' => 'Auteur supprimé']);
    }

    private function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM auteur WHERE id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }
}
