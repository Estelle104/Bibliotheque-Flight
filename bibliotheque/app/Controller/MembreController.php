<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;

class MembreController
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
            $where = 'WHERE nom LIKE ? OR prenom LIKE ? OR email LIKE ? OR telephone LIKE ?';
            $term = '%' . $search . '%';
            $params = [$term, $term, $term, $term];
        }

        $count = $this->db->prepare('SELECT COUNT(*) FROM membre ' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            'SELECT id, nom, prenom, telephone, email, date_naissance, penalise_jusqua '
            . 'FROM membre ' . $where . ' ORDER BY nom, prenom LIMIT ? OFFSET ?'
        );
        $stmt->execute(array_merge($params, [$perPage, ($page - 1) * $perPage]));

        $this->app->json([
            'membres' => $stmt->fetchAll(),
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
        $stmt = $this->db->prepare(
            'SELECT id, nom, prenom, telephone, email, date_naissance, penalise_jusqua '
            . 'FROM membre WHERE id = ?'
        );
        $stmt->execute([(int) $id]);
        $membre = $stmt->fetch();

        if (!$membre) {
            $this->app->json(['erreur' => 'Membre introuvable'], 404);
            return;
        }

        $this->app->json($membre);
    }

    public function store(): void
    {
        $data = $this->app->request()->data->getData();
        $validated = $this->validate($data);
        if (isset($validated['erreur'])) {
            $this->app->json(['erreur' => $validated['erreur']], 422);
            return;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO membre (nom, prenom, telephone, email, date_naissance) '
                . 'VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $validated['nom'],
                $validated['prenom'],
                $validated['telephone'],
                $validated['email'],
                $validated['date_naissance'],
            ]);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $this->app->json(['erreur' => 'Cette adresse courriel est déjà utilisée.'], 409);
            return;
        }

        $this->app->json(['message' => 'Membre créé', 'id' => (int) $this->db->lastInsertId()], 201);
    }

    /**
     * @param string|int $id
     */
    public function update($id): void
    {
        $data = $this->app->request()->data->getData();
        $validated = $this->validate($data);
        if (isset($validated['erreur'])) {
            $this->app->json(['erreur' => $validated['erreur']], 422);
            return;
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE membre SET nom = ?, prenom = ?, telephone = ?, email = ?, date_naissance = ? '
                . 'WHERE id = ?'
            );
            $stmt->execute([
                $validated['nom'],
                $validated['prenom'],
                $validated['telephone'],
                $validated['email'],
                $validated['date_naissance'],
                (int) $id,
            ]);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $this->app->json(['erreur' => 'Cette adresse courriel est déjà utilisée.'], 409);
            return;
        }

        if ($stmt->rowCount() === 0 && !$this->exists((int) $id)) {
            $this->app->json(['erreur' => 'Membre introuvable'], 404);
            return;
        }

        $this->app->json(['message' => 'Membre modifié']);
    }

    /**
     * @param string|int $id
     */
    public function destroy($id): void
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM membre WHERE id = ?');
            $stmt->execute([(int) $id]);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $this->app->json(['erreur' => 'Ce membre possède un historique d’emprunt et ne peut pas être supprimé.'], 409);
            return;
        }

        if ($stmt->rowCount() === 0) {
            $this->app->json(['erreur' => 'Membre introuvable'], 404);
            return;
        }

        $this->app->json(['message' => 'Membre supprimé']);
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function validate(array $data): array
    {
        $nom = trim((string) ($data['nom'] ?? ''));
        $prenom = trim((string) ($data['prenom'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $telephone = trim((string) ($data['telephone'] ?? ''));
        $dateNaissance = trim((string) ($data['date_naissance'] ?? ''));

        if ($nom === '' || $prenom === '') {
            return ['erreur' => 'Le nom et le prénom sont obligatoires.'];
        }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return ['erreur' => 'L’adresse courriel est invalide.'];
        }
        if ($dateNaissance !== '' && !$this->isDate($dateNaissance)) {
            return ['erreur' => 'La date de naissance doit être au format AAAA-MM-JJ.'];
        }

        return [
            'nom' => $nom,
            'prenom' => $prenom,
            'telephone' => $telephone !== '' ? $telephone : null,
            'email' => $email !== '' ? $email : null,
            'date_naissance' => $dateNaissance !== '' ? $dateNaissance : null,
        ];
    }

    private function isDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM membre WHERE id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }
}
