<?php

declare(strict_types=1);

namespace App\Controller;

use App\Middleware\CsrfMiddleware;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class EmpruntController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var CsrfMiddleware */
    private $csrf;

    /** @var string */
    private $driver;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db, Session $session, CsrfMiddleware $csrf)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
        $this->csrf = $csrf;
        $this->driver = (string) $db->getAttribute(\PDO::ATTR_DRIVER_NAME);
    }

    public function responsableInterface(): void
    {
        $this->renderResponsableLoanList('en cours', 'active', 'Emprunts en cours', true);
    }

    public function responsableHistorique(): void
    {
        $this->renderResponsableLoanList('terminé', 'history', 'Historique des emprunts', false);
    }

    public function responsableNouveau(): void
    {
        $this->app->render('dashboard/responsable-nouveau', [
            'csrf_token' => $this->csrf->issueToken(),
            'active_section' => 'new',
        ]);
    }

    public function responsableRetards(): void
    {
        $this->app->render('dashboard/responsable-retards', [
            'active_section' => 'late',
        ]);
    }

    public function index(): void
    {
        $query = $this->app->request()->query->getData();
        $search = trim((string) ($query['q'] ?? ''));
        $state = trim((string) ($query['etat'] ?? ''));
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = 20;
        $conditions = [];
        $params = [];

        if ($search !== '') {
            $conditions[] = '(l.nom LIKE ? OR m.nom LIKE ? OR m.prenom LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term);
        }
        if ($state !== '') {
            $conditions[] = 'et.libelle = ?';
            $params[] = $state;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $count = $this->db->prepare(
            'SELECT COUNT(*) FROM emprunt e JOIN livre l ON l.id = e.id_livre '
            . 'JOIN membre m ON m.id = e.id_emprunter '
            . 'JOIN etat_emprunt et ON et.id = e.id_etat ' . $where
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            'SELECT e.id, e.description, e.date_emprunt, e.date_retour, et.libelle AS etat, '
            . 'l.id AS id_livre, l.nom AS livre, m.id AS id_membre, m.nom AS membre_nom, '
            . 'm.prenom AS membre_prenom '
            . 'FROM emprunt e JOIN livre l ON l.id = e.id_livre '
            . 'JOIN membre m ON m.id = e.id_emprunter '
            . 'JOIN etat_emprunt et ON et.id = e.id_etat ' . $where
            . ' ORDER BY e.date_emprunt DESC, e.id DESC LIMIT ? OFFSET ?'
        );
        $stmt->execute(array_merge($params, [$perPage, ($page - 1) * $perPage]));

        $this->app->json([
            'emprunts' => $stmt->fetchAll(),
            'page' => $page,
            'parpage' => $perPage,
            'total' => $total,
        ]);
    }

    public function store(): void
    {
        $data = $this->app->request()->data->getData();
        $idLivre = filter_var($data['id_livre'] ?? null, FILTER_VALIDATE_INT);
        $idMembre = filter_var($data['id_membre'] ?? null, FILTER_VALIDATE_INT);
        $dateRetour = trim((string) ($data['date_retour'] ?? ''));
        $idResponsable = filter_var($this->session->get('utilisateur_id'), FILTER_VALIDATE_INT);

        if ($idLivre === false || $idLivre === null || $idMembre === false || $idMembre === null
            || !$this->isDate($dateRetour) || $dateRetour < date('Y-m-d')) {
            $this->app->json(['erreur' => 'Livre, membre et date de retour valide (aujourd’hui ou ultérieure) obligatoires.'], 422);
            return;
        }
        if ($idResponsable === false || $idResponsable === null) {
            $this->app->json(['erreur' => 'Non authentifié'], 401);
            return;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare('SELECT penalise_jusqua FROM membre WHERE id = ?');
            $stmt->execute([$idMembre]);
            $membre = $stmt->fetch();
            if (!$membre) {
                throw new \DomainException('Membre introuvable');
            }
            if ($membre['penalise_jusqua'] && $membre['penalise_jusqua'] >= date('Y-m-d')) {
                throw new \DomainException('Membre pénalisé jusqu’au ' . $membre['penalise_jusqua']);
            }

            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM emprunt e JOIN etat_emprunt et ON et.id = e.id_etat '
                . 'WHERE e.id_emprunter = ? AND et.libelle = ?'
            );
            $stmt->execute([$idMembre, 'en cours']);
            if ((int) $stmt->fetchColumn() > 0) {
                throw new \DomainException('Ce membre a déjà un emprunt en cours.');
            }

            $stmt = $this->db->prepare('SELECT est_disponible FROM livre WHERE id = ?');
            $stmt->execute([$idLivre]);
            $livre = $stmt->fetch();
            if (!$livre) {
                throw new \DomainException('Livre introuvable');
            }
            if (!(int) $livre['est_disponible']) {
                throw new \DomainException('Livre non disponible');
            }

            $stmt = $this->db->prepare(
                'INSERT INTO emprunt (id_livre, id_emprunter, id_utilisateur, date_emprunt, date_retour, id_etat) '
                . 'VALUES (?, ?, ?, ?, ?, (SELECT id FROM etat_emprunt WHERE libelle = ?))'
            );
            $stmt->execute([$idLivre, $idMembre, $idResponsable, date('Y-m-d'), $dateRetour, 'en cours']);
            $idEmprunt = (int) $this->db->lastInsertId();

            $stmt = $this->db->prepare('UPDATE livre SET est_disponible = 0 WHERE id = ?');
            $stmt->execute([$idLivre]);
            $this->ajouterHistorique($idEmprunt, 'en cours');

            $this->db->commit();
        } catch (\DomainException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->app->json(['erreur' => $e->getMessage()], 400);
            return;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $this->app->json(['message' => 'Emprunt créé', 'id_emprunt' => $idEmprunt], 201);
    }

    /**
     * @param string|int $idEmprunt
     */
    public function retour($idEmprunt): void
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                'SELECT e.*, et.libelle AS etat_libelle, '
                . $this->retardExpression() . ' AS retard_jours '
                . 'FROM emprunt e JOIN etat_emprunt et ON et.id = e.id_etat WHERE e.id = ?'
            );
            $stmt->execute([(int) $idEmprunt]);
            $emprunt = $stmt->fetch();

            if (!$emprunt) {
                throw new \DomainException('Emprunt introuvable');
            }
            if ($emprunt['etat_libelle'] !== 'en cours') {
                throw new \DomainException('Cet emprunt est déjà clôturé');
            }

            $retard = max(0, (int) $emprunt['retard_jours']);
            $penaliteAppliquee = false;
            if ($retard > 0) {
                $confQuery = $this->db->query(
                    'SELECT nb_jour_retard, penalisation FROM conf_retard ORDER BY id LIMIT 1'
                );
                $conf = $confQuery === false ? false : $confQuery->fetch();
                if ($conf && $retard >= (int) $conf['nb_jour_retard']) {
                    $joursPenalite = max(0, (int) $conf['penalisation']);
                    $dateFin = (new \DateTimeImmutable('today'))
                        ->modify('+' . $joursPenalite . ' days')
                        ->format('Y-m-d');
                    $stmt = $this->db->prepare('UPDATE membre SET penalise_jusqua = ? WHERE id = ?');
                    $stmt->execute([$dateFin, $emprunt['id_emprunter']]);
                    $penaliteAppliquee = true;
                }
                $this->ajouterHistorique((int) $idEmprunt, 'en retard');
            }

            $stmt = $this->db->prepare(
                'UPDATE emprunt SET id_etat = (SELECT id FROM etat_emprunt WHERE libelle = ?) WHERE id = ?'
            );
            $stmt->execute(['terminé', (int) $idEmprunt]);
            $stmt = $this->db->prepare('UPDATE livre SET est_disponible = 1 WHERE id = ?');
            $stmt->execute([$emprunt['id_livre']]);
            $this->ajouterHistorique((int) $idEmprunt, 'terminé');

            $this->db->commit();
        } catch (\DomainException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->app->json(['erreur' => $e->getMessage()], 400);
            return;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        $this->app->json([
            'message' => 'Retour enregistré',
            'retard_jours' => $retard,
            'penalite_appliquee' => $penaliteAppliquee,
        ]);
    }

    public function retards(): void
    {
        $query = $this->app->request()->query->getData();
        $search = trim((string) ($query['q'] ?? ''));
        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = 20;
        $conditions = [
            'et.libelle = ?',
            'e.date_retour < ' . $this->todayExpression(),
        ];
        $params = ['en cours'];

        if ($search !== '') {
            $conditions[] = '(l.nom LIKE ? OR m.nom LIKE ? OR m.prenom LIKE ?)';
            $term = '%' . $search . '%';
            array_push($params, $term, $term, $term);
        }
        $where = 'WHERE ' . implode(' AND ', $conditions);
        $joins = 'FROM emprunt e JOIN membre m ON m.id = e.id_emprunter '
            . 'JOIN livre l ON l.id = e.id_livre '
            . 'JOIN etat_emprunt et ON et.id = e.id_etat ';

        $count = $this->db->prepare('SELECT COUNT(*) ' . $joins . $where);
        if ($count === false) {
            throw new \RuntimeException('Impossible de compter les emprunts en retard.');
        }
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $this->db->prepare(
            'SELECT e.id, e.date_emprunt, e.date_retour, m.nom AS membre_nom, '
            . 'm.prenom AS membre_prenom, l.nom AS livre_nom, '
            . $this->retardExpression() . ' AS jours_retard '
            . $joins . $where
            . ' ORDER BY jours_retard DESC, e.id DESC LIMIT ? OFFSET ?'
        );
        if ($stmt === false) {
            throw new \RuntimeException('Impossible de récupérer les emprunts en retard.');
        }
        $stmt->execute(array_merge($params, [$perPage, ($page - 1) * $perPage]));
        $retards = $stmt->fetchAll();
        $this->app->json([
            'notifications' => $retards,
            'page' => $page,
            'parpage' => $perPage,
            'total' => $total,
        ]);
    }

    private function renderResponsableLoanList(
        string $state,
        string $section,
        string $title,
        bool $canReturn
    ): void {
        $this->app->render('dashboard/responsable-emprunts', [
            'active_section' => $section,
            'can_return' => $canReturn,
            'csrf_token' => $this->csrf->issueToken(),
            'loan_state' => $state,
            'page_title' => $title,
        ]);
    }

    private function ajouterHistorique(int $idEmprunt, string $etat): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO histo_emprunt (id_emprunt, id_etat, date_modification) '
            . 'VALUES (?, (SELECT id FROM etat_emprunt WHERE libelle = ?), datetime(\'now\'))'
        );
        $stmt->execute([$idEmprunt, $etat]);
    }

    private function isDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    /**
     * Return a SQL expression for the number of days since the due date.
     */
    private function retardExpression(): string
    {
        return $this->driver === 'mysql'
            ? 'DATEDIFF(CURDATE(), e.date_retour)'
            : 'CAST(julianday(date(\'now\')) - julianday(e.date_retour) AS INTEGER)';
    }

    private function todayExpression(): string
    {
        return $this->driver === 'mysql' ? 'CURDATE()' : 'date(\'now\')';
    }
}
