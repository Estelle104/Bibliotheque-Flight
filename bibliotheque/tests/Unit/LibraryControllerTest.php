<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\MembreController;
use App\Controller\EmpruntController;
use App\Middleware\CsrfMiddleware;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\net\Request;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class LibraryControllerTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec('PRAGMA foreign_keys = ON');
        $migration = file_get_contents(__DIR__ . '/../../migrations/20261206200000_create_library.sql');
        if ($migration === false) {
            $this->fail('Unable to read the library migration.');
        }
        $this->db->exec($migration);
    }

    public function testLibraryMigrationSeedsSearchableMembersAndBooks(): void
    {
        $this->assertSame(5, $this->countRows('auteur'));
        $this->assertSame(6, $this->countRows('livre'));
        $this->assertSame(4, $this->countRows('membre'));
    }

    public function testStandaloneSqliteSchemaSeedsDemoData(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('PRAGMA foreign_keys = ON');
        $sql = file_get_contents(dirname(__DIR__, 3) . '/table_sqlite.sql');
        if ($sql === false) {
            $this->fail('Unable to read the standalone SQLite schema.');
        }
        $db->exec($sql);

        $this->assertSame(5, $this->countRows('auteur', $db));
        $this->assertSame(6, $this->countRows('livre', $db));
        $this->assertSame(4, $this->countRows('membre', $db));
    }

    public function testMemberListFiltersBySearchTerm(): void
    {
        $request = new Request();
        $request->query = new Collection(['q' => 'Lina']);
        $app = $this->createEngineMock($request);

        $app->expects($this->once())
            ->method('json')
            ->with($this->callback(static function (array $payload): bool {
                return count($payload['membres']) === 1
                    && $payload['membres'][0]['prenom'] === 'Lina'
                    && $payload['total'] === 1;
            }));

        (new MembreController($app, $this->db))->index();
    }

    public function testMemberCreationRejectsInvalidEmail(): void
    {
        $request = new Request();
        $request->data = new Collection([
            'nom' => 'Test',
            'prenom' => 'Membre',
            'email' => 'not-an-email',
        ]);
        $app = $this->createEngineMock($request);

        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return isset($payload['erreur']);
                }),
                422
            );

        (new MembreController($app, $this->db))->store();
        $this->assertSame(4, $this->countRows('membre'));
    }

    public function testMemberCreationRejectsDuplicateEmail(): void
    {
        $request = new Request();
        $request->data = new Collection([
            'nom' => 'Nouveau',
            'prenom' => 'Membre',
            'email' => 'lina.dubois@example.test',
        ]);
        $app = $this->createEngineMock($request);
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return isset($payload['erreur']);
                }),
                409
            );

        (new MembreController($app, $this->db))->store();
        $this->assertSame(4, $this->countRows('membre'));
    }

    public function testMemberCannotHaveTwoActiveLoans(): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO utilisateur (nom, prenom, email, mdp, id_role) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            'Test',
            'Responsable',
            'test@example.test',
            password_hash('unit-test-password', PASSWORD_DEFAULT),
            2,
        ]);

        $session = new Session(['test_mode' => true, 'test_session_id' => uniqid('library-test-', true)]);
        $session->set('utilisateur_id', (int) $this->db->lastInsertId());
        $request = new Request();
        $request->data = new Collection([
            'id_livre' => 1,
            'id_membre' => 1,
            'date_retour' => date('Y-m-d', strtotime('+7 days')),
        ]);
        $app = $this->createEngineMock($request);
        $csrf = new CsrfMiddleware($app, $session);
        $app->expects($this->once())
            ->method('json')
            ->with($this->callback(static function (array $payload): bool {
                return isset($payload['id_emprunt']);
            }), 201);

        (new EmpruntController($app, $this->db, $session, $csrf))->store();
        $this->assertSame(0, (int) $this->scalar('SELECT est_disponible FROM livre WHERE id = 1'));

        $request->data = new Collection([
            'id_livre' => 2,
            'id_membre' => 1,
            'date_retour' => date('Y-m-d', strtotime('+7 days')),
        ]);
        $secondApp = $this->createEngineMock($request);
        $secondCsrf = new CsrfMiddleware($secondApp, $session);
        $secondApp->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return isset($payload['erreur']);
                }),
                400
            );

        (new EmpruntController($secondApp, $this->db, $session, $secondCsrf))->store();
        $this->assertSame(1, $this->countRows('emprunt'));
        $this->assertSame(1, (int) $this->scalar('SELECT est_disponible FROM livre WHERE id = 2'));
    }

    public function testOverdueLoansAreSearchableAndPaginated(): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO utilisateur (nom, prenom, email, mdp, id_role) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            'Test',
            'Responsable',
            'retards@example.test',
            password_hash('unit-test-password', PASSWORD_DEFAULT),
            2,
        ]);
        $idResponsable = (int) $this->db->lastInsertId();

        $stmt = $this->db->prepare(
            'INSERT INTO emprunt (id_livre, id_emprunter, id_utilisateur, date_emprunt, date_retour, id_etat) '
            . 'VALUES (?, ?, ?, ?, ?, ?)'
        );
        for ($i = 0; $i < 21; $i++) {
            $stmt->execute([
                1,
                1,
                $idResponsable,
                date('Y-m-d', strtotime('-10 days')),
                date('Y-m-d', strtotime('-2 days')),
                1,
            ]);
        }

        $request = new Request();
        $request->query = new Collection(['q' => 'Misérables', 'page' => 2]);
        $app = $this->createEngineMock($request);
        $app->expects($this->once())
            ->method('json')
            ->with($this->callback(static function (array $payload): bool {
                return count($payload['notifications']) === 1
                    && $payload['page'] === 2
                    && $payload['parpage'] === 20
                    && $payload['total'] === 21;
            }));

        $session = new Session(['test_mode' => true, 'test_session_id' => uniqid('retards-test-', true)]);
        $csrf = new CsrfMiddleware($app, $session);
        (new EmpruntController($app, $this->db, $session, $csrf))->retards();
    }

    /**
     * @return Engine&MockObject
     */
    private function createEngineMock(Request $request): Engine
    {
        /** @var Engine&MockObject $app */
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'json'])
            ->getMock();
        $app->method('request')->willReturn($request);
        return $app;
    }

    private function countRows(string $table, ?SimplePdo $database = null): int
    {
        $database = $database ?? $this->db;
        $stmt = $database->query('SELECT COUNT(*) FROM ' . $table);
        if ($stmt === false) {
            $this->fail('Unable to count rows in ' . $table . '.');
        }

        return (int) $stmt->fetchColumn();
    }

    /**
     * @return mixed
     */
    private function scalar(string $query)
    {
        $stmt = $this->db->query($query);
        if ($stmt === false) {
            $this->fail('Unable to execute scalar test query.');
        }

        return $stmt->fetchColumn();
    }
}
