<?php
// app/Controller/EmpruntController.php

namespace App\Controller;

use Flight;

class EmpruntController
{
    // POST /emprunts
    public function store()
    {
        $data      = Flight::request()->data->getData();
        $idLivre   = $data['id_livre'] ?? null;
        $idMembre  = $data['id_membre'] ?? null;
        $dateRetour = $data['date_retour'] ?? null;

        if (!$idLivre || !$idMembre || !$dateRetour) {
            Flight::json(['erreur' => 'Champs manquants'], 422);
            return;
        }

        $idResponsable = $_SESSION['utilisateur_id'] ?? null;
        if (!$idResponsable) {
            Flight::json(['erreur' => 'Non authentifié'], 401);
            return;
        }

        $pdo = Flight::db();

        try {
            $pdo->beginTransaction();

            // RÈGLE 1 : Membre pénalisé ?
            $stmt = $pdo->prepare('SELECT penalise_jusqua FROM membre WHERE id = ?');
            $stmt->execute([$idMembre]);
            $membre = $stmt->fetch();
            if (!$membre) {
                throw new \Exception('Membre introuvable');
            }
            // Comparaison de dates en SQLite : date('now') renvoie YYYY-MM-DD
            if ($membre['penalise_jusqua'] && $membre['penalise_jusqua'] >= date('Y-m-d')) {
                throw new \Exception('Membre pénalisé jusqu\'au ' . $membre['penalise_jusqua']);
            }

            // RÈGLE 2 : Un seul emprunt actif
            $stmt = $pdo->prepare('
                SELECT COUNT(*) AS total
                FROM emprunt e
                JOIN etat_emprunt et ON et.id = e.id_etat
                WHERE e.id_emprunter = ?
                  AND et.libelle IN (\'en cours\', \'en retard\')
            ');
            $stmt->execute([$idMembre]);
            if ((int)$stmt->fetch()['total'] > 0) {
                throw new \Exception('Ce membre a déjà un emprunt en cours.');
            }

            // RÈGLE 3 : Livre disponible ?
            $stmt = $pdo->prepare('SELECT est_disponible FROM livre WHERE id = ?');
            $stmt->execute([$idLivre]);
            $livre = $stmt->fetch();
            if (!$livre) {
                throw new \Exception('Livre introuvable');
            }
            if (!(int)$livre['est_disponible']) {
                throw new \Exception('Livre non disponible');
            }

            // INSERT (SQLite supporte les sous-requêtes comme MySQL)
            $stmt = $pdo->prepare('
                INSERT INTO emprunt (id_livre, id_emprunter, id_utilisateur,
                                     date_emprunt, date_retour, id_etat)
                VALUES (?, ?, ?,
                        date(\'now\'), ?,
                        (SELECT id FROM etat_emprunt WHERE libelle = \'en cours\'))
            ');
            $stmt->execute([$idLivre, $idMembre, $idResponsable, $dateRetour]);
            $idEmprunt = (int)$pdo->lastInsertId();

            // Livre → indisponible (INTEGER 0)
            $stmt = $pdo->prepare('UPDATE livre SET est_disponible = 0 WHERE id = ?');
            $stmt->execute([$idLivre]);

            // Historique
            $stmt = $pdo->prepare('
                INSERT INTO histo_emprunt (id_emprunt, id_etat, date_modification)
                VALUES (?, (SELECT id FROM etat_emprunt WHERE libelle = \'en cours\'), datetime(\'now\'))
            ');
            $stmt->execute([$idEmprunt]);

            $pdo->commit();
            Flight::json(['message' => 'Emprunt créé', 'id_emprunt' => $idEmprunt], 201);
        } catch (\Exception $e) {
            $pdo->rollBack();
            Flight::json(['erreur' => $e->getMessage()], 400);
        }
    }

    // POST /emprunts/@id/retour
    public function retour($idEmprunt)
    {
        $pdo = Flight::db();

        try {
            $pdo->beginTransaction();

            // Récupération
            $stmt = $pdo->prepare('
                SELECT e.*, et.libelle AS etat_libelle,
                       CAST(julianday(date(\'now\')) - julianday(e.date_retour) AS INTEGER) AS retard_jours
                FROM emprunt e
                JOIN etat_emprunt et ON et.id = e.id_etat
                WHERE e.id = ?
            ');
            $stmt->execute([$idEmprunt]);
            $emprunt = $stmt->fetch();

            if (!$emprunt) {
                throw new \Exception('Emprunt introuvable');
            }
            if (!in_array($emprunt['etat_libelle'], ['en cours', 'en retard'], true)) {
                throw new \Exception('Cet emprunt est déjà clôturé');
            }

            // Calcul du retard : julianday donne la diff en jours (positif = en retard)
            $retard = max(0, (int)$emprunt['retard_jours']);
            $nouvelEtat = $retard > 0 ? 'en retard' : 'terminé';

            // Mise à jour de l'état
            $stmt = $pdo->prepare('
                UPDATE emprunt
                SET id_etat = (SELECT id FROM etat_emprunt WHERE libelle = ?)
                WHERE id = ?
            ');
            $stmt->execute([$nouvelEtat, $idEmprunt]);

            // Pénalité
            $penaliteAppliquee = false;
            if ($retard > 0) {
                $conf = $pdo->query('SELECT nb_jour_retard, penalisation FROM conf_retard LIMIT 1')->fetch();
                if ($conf && $retard >= (int)$conf['nb_jour_retard']) {
                    // SQLite : date('now', '+N days') — on calcule en PHP pour éviter l'injection
                    $dateFin = date('Y-m-d', strtotime('+' . (int)$conf['penalisation'] . ' days'));
                    $stmt = $pdo->prepare('UPDATE membre SET penalise_jusqua = ? WHERE id = ?');
                    $stmt->execute([$dateFin, $emprunt['id_emprunter']]);
                    $penaliteAppliquee = true;
                }
            }

            // Livre → disponible
            $stmt = $pdo->prepare('UPDATE livre SET est_disponible = 1 WHERE id = ?');
            $stmt->execute([$emprunt['id_livre']]);

            // Historique
            $stmt = $pdo->prepare('
                INSERT INTO histo_emprunt (id_emprunt, id_etat, date_modification)
                VALUES (?, (SELECT id FROM etat_emprunt WHERE libelle = ?), datetime(\'now\'))
            ');
            $stmt->execute([$idEmprunt, $nouvelEtat]);

            $pdo->commit();
            Flight::json([
                'message'             => 'Retour enregistré',
                'retard_jours'        => $retard,
                'penalite_appliquee'  => $penaliteAppliquee,
            ]);
        } catch (\Exception $e) {
            $pdo->rollBack();
            Flight::json(['erreur' => $e->getMessage()], 400);
        }
    }

    // GET /api/dashboard/retards
    public function retards()
    {
        $pdo = Flight::db();
        $stmt = $pdo->query('
            SELECT e.id, e.date_emprunt, e.date_retour,
                   m.nom AS membre_nom, m.prenom AS membre_prenom,
                   l.nom AS livre_nom,
                   CAST(julianday(date(\'now\')) - julianday(e.date_retour) AS INTEGER) AS jours_retard
            FROM emprunt e
            JOIN membre m ON m.id = e.id_emprunter
            JOIN livre l ON l.id = e.id_livre
            JOIN etat_emprunt et ON et.id = e.id_etat
            WHERE et.libelle IN (\'en cours\', \'en retard\')
              AND e.date_retour < date(\'now\')
            ORDER BY jours_retard DESC
        ');
        $retards = $stmt->fetchAll();
        Flight::json(['notifications' => $retards, 'total' => count($retards)]);
    }
}