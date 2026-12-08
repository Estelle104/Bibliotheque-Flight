<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use App\Middleware\CsrfMiddleware;

class AdminController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var CsrfMiddleware */
    private $csrf;

    public function __construct(Engine $app, SimplePdo $db, CsrfMiddleware $csrf)
    {
        $this->app = $app;
        $this->db = $db;
        $this->csrf = $csrf;
    }

    public function retardsPage(): void
    {
        $this->app->render('admin/retards');
    }

    public function retardSettingsPage(): void
    {
        $this->app->render('admin/parametres', [
            'configuration' => $this->retardConfiguration(),
            'csrf_token' => $this->csrf->issueToken(),
        ]);
    }

    public function updateRetardConfiguration(): void
    {
        $data = $this->app->request()->data->getData();
        $threshold = $this->validatedInteger($data['nb_jour_retard'] ?? null, 0);
        $penaltyDays = $this->validatedInteger($data['penalisation'] ?? null, 1);
        if ($threshold === null || $penaltyDays === null) {
            $this->app->json([
                'erreur' => 'Le seuil doit être un nombre entier positif ou nul et la durée doit être d’au moins un jour.',
            ], 422);
            return;
        }

        $stmt = $this->db->query('SELECT id FROM conf_retard ORDER BY id LIMIT 1');
        if ($stmt === false) {
            throw new \RuntimeException('Impossible de lire la configuration des retards.');
        }
        $id = $stmt->fetchColumn();

        if ($id === false) {
            $stmt = $this->db->prepare(
                'INSERT INTO conf_retard (nb_jour_retard, penalisation) VALUES (?, ?)'
            );
            $stmt->execute([$threshold, $penaltyDays]);
        } else {
            $stmt = $this->db->prepare(
                'UPDATE conf_retard SET nb_jour_retard = ?, penalisation = ? WHERE id = ?'
            );
            $stmt->execute([$threshold, $penaltyDays, (int) $id]);
        }

        $this->app->json(['message' => 'Configuration des pénalités enregistrée.']);
    }

    /**
     * @return array{nb_jour_retard:int,penalisation:int}
     */
    private function retardConfiguration(): array
    {
        $stmt = $this->db->query(
            'SELECT nb_jour_retard, penalisation FROM conf_retard ORDER BY id LIMIT 1'
        );
        if ($stmt === false) {
            throw new \RuntimeException('Impossible de lire la configuration des retards.');
        }
        $configuration = $stmt->fetch();
        if (!is_array($configuration)) {
            throw new \RuntimeException('La configuration des retards est absente.');
        }

        return [
            'nb_jour_retard' => (int) $configuration['nb_jour_retard'],
            'penalisation' => (int) $configuration['penalisation'],
        ];
    }

    /**
     * @param mixed $value
     */
    private function validatedInteger($value, int $minimum): ?int
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);
        return $integer !== false && $integer >= $minimum ? $integer : null;
    }
}
