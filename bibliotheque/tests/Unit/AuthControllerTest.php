<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testHomeRendersLoginWhenNoUserIsAuthenticated(): void
    {
        $app = $this->createEngineMock();
        $app->expects($this->once())
            ->method('render')
            ->with('auth/login', ['erreur' => null]);
        $app->expects($this->never())->method('redirect');

        $this->createController($app, $this->createSession())->home();
    }

    public function testHomeRedirectsAuthenticatedAdminToDashboard(): void
    {
        $app = $this->createEngineMock();
        $app->expects($this->once())->method('redirect')->with('/admin');
        $app->expects($this->never())->method('render');

        $session = $this->createSession();
        $session->set('utilisateur_id', 1);
        $session->set('utilisateur_role', 1);

        $this->createController($app, $session)->home();
    }

    public function testHomeRedirectsAuthenticatedResponsableToDashboard(): void
    {
        $app = $this->createEngineMock();
        $app->expects($this->once())->method('redirect')->with('/responsable');
        $app->expects($this->never())->method('render');

        $session = $this->createSession();
        $session->set('utilisateur_id', 2);
        $session->set('utilisateur_role', 2);

        $this->createController($app, $session)->home();
    }

    private function createController(Engine $app, Session $session): AuthController
    {
        return new AuthController($app, new SimplePdo('sqlite::memory:'), $session);
    }

    private function createSession(): Session
    {
        return new Session(['test_mode' => true, 'test_session_id' => uniqid('auth-test-', true)]);
    }

    /**
     * @return Engine&MockObject
     */
    private function createEngineMock(): Engine
    {
        /** @var Engine&MockObject $app */
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render', 'redirect'])
            ->getMock();

        return $app;
    }
}
