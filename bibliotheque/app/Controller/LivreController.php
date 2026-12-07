<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;

class LivreController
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
            $where = 'WHERE l.nom LIKE ? OR a.nom LIKE ? OR a.prenom LIKE ? OR t.libelle LIKE ?';
            $term = '%' . $search . '%';
            $params = [$term, $term, $term, $term];
        }

        $count = $this->db->prepare(
            'SELECT COUNT(*) FROM livre l JOIN auteur a ON a.id = l.id_auteur '
            . 'JOIN type_livre t ON t.id = l.id_type_livre ' . $where
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            'SELECT l.id, l.nom, l.date_publication, l.est_disponible, '
            . 'a.id AS id_auteur, a.nom AS auteur_nom, a.prenom AS auteur_prenom, '
            . 't.id AS id_type_livre, t.libelle AS type_libelle '
            . 'FROM livre l JOIN auteur a ON a.id = l.id_auteur '
            . 'JOIN type_livre t ON t.id = l.id_type_livre ' . $where
            . ' ORDER BY l.nom LIMIT ? OFFSET ?'
        );
        $stmt->execute(array_merge($params, [$perPage, ($page - 1) * $perPage]));

        $this->app->json([
            'livres' => $stmt->fetchAll(),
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
            'SELECT l.id, l.nom, l.date_publication, l.est_disponible, '
            . 'a.id AS id_auteur, a.nom AS auteur_nom, a.prenom AS auteur_prenom, '
            . 't.id AS id_type_livre, t.libelle AS type_libelle '
            . 'FROM livre l JOIN auteur a ON a.id = l.id_auteur '
            . 'JOIN type_livre t ON t.id = l.id_type_livre WHERE l.id = ?'
        );
        $stmt->execute([(int) $id]);
        $livre = $stmt->fetch();

        if (!$livre) {
            $this->app->json(['erreur' => 'Livre introuvable'], 404);
            return;
        }

        $this->app->json($livre);
    }

    public function store(): void
    {
        $data = $this->app->request()->data->getData();
        $validated = $this->validate($data);
        if (isset($validated['erreur'])) {
            $this->app->json(['erreur' => $validated['erreur']], 422);
            return;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO livre (nom, id_auteur, date_publication, id_type_livre, est_disponible) '
            . 'VALUES (?, ?, ?, ?, 1)'
        );
        $stmt->execute([
            $validated['nom'],
            $validated['id_auteur'],
            $validated['date_publication'],
            $validated['id_type_livre'],
        ]);

        $this->app->json(['message' => 'Livre créé', 'id' => (int) $this->db->lastInsertId()], 201);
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

        $stmt = $this->db->prepare(
            'UPDATE livre SET nom = ?, id_auteur = ?, date_publication = ?, id_type_livre = ? WHERE id = ?'
        );
        $stmt->execute([
            $validated['nom'],
            $validated['id_auteur'],
            $validated['date_publication'],
            $validated['id_type_livre'],
            (int) $id,
        ]);

        if ($stmt->rowCount() === 0 && !$this->exists((int) $id)) {
            $this->app->json(['erreur' => 'Livre introuvable'], 404);
            return;
        }

        $this->app->json(['message' => 'Livre modifié']);
    }

    /**
     * @param string|int $id
     */
    public function destroy($id): void
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM livre WHERE id = ?');
            $stmt->execute([(int) $id]);
        } catch (\PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $this->app->json(['erreur' => 'Ce livre possède un historique d’emprunt et ne peut pas être supprimé.'], 409);
            return;
        }

        if ($stmt->rowCount() === 0) {
            $this->app->json(['erreur' => 'Livre introuvable'], 404);
            return;
        }

        $this->app->json(['message' => 'Livre supprimé']);
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function validate(array $data): array
    {
        $nom = trim((string) ($data['nom'] ?? ''));
        $idAuteur = filter_var($data['id_auteur'] ?? null, FILTER_VALIDATE_INT);
        $idType = filter_var($data['id_type_livre'] ?? null, FILTER_VALIDATE_INT);
        $date = trim((string) ($data['date_publication'] ?? ''));

        if ($nom === '' || $idAuteur === false || $idAuteur === null || $idType === false || $idType === null) {
            return ['erreur' => 'Le titre, l’auteur et le type de livre sont obligatoires.'];
        }
        if ($date !== '' && !$this->isDate($date)) {
            return ['erreur' => 'La date de publication doit être au format AAAA-MM-JJ.'];
        }

        $author = $this->db->prepare('SELECT 1 FROM auteur WHERE id = ?');
        $author->execute([$idAuteur]);
        $type = $this->db->prepare('SELECT 1 FROM type_livre WHERE id = ?');
        $type->execute([$idType]);
        if (!$author->fetchColumn() || !$type->fetchColumn()) {
            return ['erreur' => 'L’auteur ou le type de livre sélectionné est introuvable.'];
        }

        return [
            'nom' => $nom,
            'id_auteur' => (int) $idAuteur,
            'id_type_livre' => (int) $idType,
            'date_publication' => $date !== '' ? $date : null,
        ];
    }

    private function isDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM livre WHERE id = ?');
        $stmt->execute([$id]);
        return (bool) $stmt->fetchColumn();
    }
}
