<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;

class ResponsableController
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
        $where = '';
        $params = [];
        if ($search !== '') {
            $where = 'WHERE u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?';
            $term = '%' . $search . '%';
            $params = [$term, $term, $term];
        }

        $stmt = $this->db->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, r.id AS id_role, r.libelle AS role '
            . 'FROM utilisateur u JOIN role_utilisateur r ON r.id = u.id_role '
            . $where . ' ORDER BY u.nom, u.prenom'
        );
        $stmt->execute($params);
        $this->app->json(['responsables' => $stmt->fetchAll()]);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, r.id AS id_role, r.libelle AS role '
            . 'FROM utilisateur u JOIN role_utilisateur r ON r.id = u.id_role WHERE u.id = ?'
        );
        $stmt->execute([(int) $id]);
        $responsable = $stmt->fetch();

        if (!$responsable) {
            $this->app->json(['erreur' => 'Responsable introuvable'], 404);
            return;
        }

        $this->app->json($responsable);
    }

    public function store(): void
    {
        $data = $this->app->request()->data->getData();
        $validated = $this->validate($data, true);
        if (isset($validated['erreur'])) {
            $this->app->json(['erreur' => $validated['erreur']], 422);
            return;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO utilisateur (nom, prenom, email, mdp, id_role) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $validated['nom'],
                $validated['prenom'],
                $validated['email'],
                password_hash($validated['mdp'], PASSWORD_DEFAULT),
                $validated['id_role'],
            ]);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $this->app->json(['erreur' => 'Cette adresse courriel est déjà utilisée.'], 409);
            return;
        }

        $this->app->json(
            ['message' => 'Responsable créé', 'id' => (int) $this->db->lastInsertId()],
            201
        );
    }

    /**
     * @param string|int $id
     */
    public function update($id): void
    {
        $data = $this->app->request()->data->getData();
        $validated = $this->validate($data, false);
        if (isset($validated['erreur'])) {
            $this->app->json(['erreur' => $validated['erreur']], 422);
            return;
        }

        $sql = 'UPDATE utilisateur SET nom = ?, prenom = ?, email = ?, id_role = ?';
        $params = [
            $validated['nom'],
            $validated['prenom'],
            $validated['email'],
            $validated['id_role'],
        ];
        if ($validated['mdp'] !== '') {
            $sql .= ', mdp = ?';
            $params[] = password_hash($validated['mdp'], PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id = ?';
        $params[] = (int) $id;

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $this->app->json(['erreur' => 'Cette adresse courriel est déjà utilisée.'], 409);
            return;
        }

        if ($stmt->rowCount() === 0 && !$this->exists((int) $id)) {
            $this->app->json(['erreur' => 'Responsable introuvable'], 404);
            return;
        }

        $this->app->json(['message' => 'Responsable modifié']);
    }

    /**
     * @param string|int $id
     */
    public function destroy($id): void
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM utilisateur WHERE id = ?');
            $stmt->execute([(int) $id]);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $this->app->json(['erreur' => 'Ce responsable est associé à un emprunt et ne peut pas être supprimé.'], 409);
            return;
        }

        if ($stmt->rowCount() === 0) {
            $this->app->json(['erreur' => 'Responsable introuvable'], 404);
            return;
        }

        $this->app->json(['message' => 'Responsable supprimé']);
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function validate(array $data, bool $passwordRequired): array
    {
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['mdp'] ?? '');
        $roleId = filter_var($data['id_role'] ?? null, FILTER_VALIDATE_INT);

        if ($nom === '' || $prenom === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['erreur' => 'Nom, prénom et adresse courriel valide sont obligatoires.'];
        }
        if ($passwordRequired && $password === '') {
            return ['erreur' => 'Le mot de passe est obligatoire.'];
        }
        if ($password !== '' && strlen($password) < 12) {
            return ['erreur' => 'Le mot de passe doit contenir au moins 12 caractères.'];
        }
        if ($roleId === false) {
            return ['erreur' => 'Le rôle sélectionné est invalide.'];
        }

        $role = $this->db->prepare('SELECT 1 FROM role_utilisateur WHERE id = ?');
        $role->execute([$roleId]);
        if (!$role->fetchColumn()) {
            return ['erreur' => 'Le rôle sélectionné est introuvable.'];
        }

        return [
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'mdp' => $password,
            'id_role' => (int) $roleId,
        ];
    }

    private function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM utilisateur WHERE id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }
}
