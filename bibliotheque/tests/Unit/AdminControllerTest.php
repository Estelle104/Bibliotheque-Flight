<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AdminController;
use App\Middleware\CsrfMiddleware;
use flight\database\SimplePdo;
use flight\Engine;
use flight\net\Request;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AdminControllerTest extends TestCase
{
    /** @var SimplePdo */
    private $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $migration = file_get_contents(__DIR__ . '/../../migrations/20261206200000_create_library.sql');
        if ($migration === false) {
            $this->fail('Unable to read the library migration.');
        }
        $this->db->exec($migration);
    }

    public function testAdminCanUpdatePenaltyConfigurationWithSessionToken(): void
    {
        $token = 'valid-session-token';
        $session = $this->createSession($token);
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => $token,
            'nb_jour_retard' => '3',
            'penalisation' => '10',
        ]);
        $app = $this->createEngineMock($request);
        $app->expects($this->once())
            ->method('json')
            ->with(['message' => 'Configuration des pénalités enregistrée.']);

        (new AdminController($app, $this->db, new CsrfMiddleware($app, $session)))
            ->updateRetardConfiguration();

        $stmt = $this->db->query(
            'SELECT nb_jour_retard, penalisation FROM conf_retard ORDER BY id LIMIT 1'
        );
        $this->assertNotFalse($stmt);
        $configuration = $stmt->fetch();
        $this->assertSame(3, (int) $configuration['nb_jour_retard']);
        $this->assertSame(10, (int) $configuration['penalisation']);
    }

    public function testPenaltyConfigurationRejectsNegativeDays(): void
    {
        $token = 'valid-session-token';
        $request = new Request();
        $request->data = new Collection([
            'csrf_token' => $token,
            'nb_jour_retard' => '-1',
            'penalisation' => '7',
        ]);
        $app = $this->createEngineMock($request);
        $app->expects($this->once())
            ->method('json')
            ->with(
                ['erreur' => 'Le seuil doit être un nombre entier positif ou nul et la durée doit être d’au moins un jour.'],
                422
            );

        $session = $this->createSession($token);
        (new AdminController($app, $this->db, new CsrfMiddleware($app, $session)))
            ->updateRetardConfiguration();

        $stmt = $this->db->query(
            'SELECT nb_jour_retard, penalisation FROM conf_retard ORDER BY id LIMIT 1'
        );
        $this->assertNotFalse($stmt);
        $configuration = $stmt->fetch();
        $this->assertSame(0, (int) $configuration['nb_jour_retard']);
        $this->assertSame(7, (int) $configuration['penalisation']);
    }

    private function createSession(string $token): Session
    {
        $session = new Session(['test_mode' => true, 'test_session_id' => uniqid('admin-test-', true)]);
        $session->set('csrf_token', $token);
        return $session;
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
}
