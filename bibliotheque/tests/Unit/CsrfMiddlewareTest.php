<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Middleware\CsrfMiddleware;
use flight\Engine;
use flight\net\Request;
use flight\net\Response;
use flight\Session;
use flight\util\Collection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CsrfMiddlewareTest extends TestCase
{
    public function testIssueTokenCreatesAndReusesSessionToken(): void
    {
        $session = $this->createSession();
        $app = $this->createEngineMock();
        $middleware = new CsrfMiddleware($app, $session);

        $token = $middleware->issueToken();

        $this->assertSame(64, strlen($token));
        $this->assertSame($token, $session->get('csrf_token'));
        $this->assertSame($token, $middleware->issueToken());
    }

    public function testBeforeRejectsInvalidToken(): void
    {
        $request = new Request();
        $request->data = new Collection(['csrf_token' => 'invalid']);
        $session = $this->createSession();
        $session->set('csrf_token', 'valid-session-token');

        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $response->expects($this->once())
            ->method('header')
            ->with('Content-Type', 'application/json')
            ->willReturn($response);

        $app = $this->createEngineMock($request, $response);
        $app->expects($this->once())
            ->method('halt')
            ->with(
                403,
                json_encode(
                    ['erreur' => 'Jeton de sécurité invalide. Rechargez la page puis réessayez.'],
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                )
            );

        (new CsrfMiddleware($app, $session))->before([]);
    }

    public function testBeforeAllowsMatchingToken(): void
    {
        $token = 'valid-session-token';
        $request = new Request();
        $request->data = new Collection(['csrf_token' => $token]);
        $response = $this->getMockBuilder(Response::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['header'])
            ->getMock();
        $app = $this->createEngineMock($request, $response);
        $app->expects($this->never())->method('halt');

        (new CsrfMiddleware($app, $this->createSession($token)))->before([]);
    }

    private function createSession(?string $token = null): Session
    {
        $session = new Session(['test_mode' => true, 'test_session_id' => uniqid('csrf-test-', true)]);
        if ($token !== null) {
            $session->set('csrf_token', $token);
        }

        return $session;
    }

    /**
     * @return Engine&MockObject
     */
    private function createEngineMock(?Request $request = null, ?Response $response = null): Engine
    {
        /** @var Engine&MockObject $app */
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'response', 'halt'])
            ->getMock();

        if ($request !== null) {
            $app->method('request')->willReturn($request);
        }
        if ($response !== null) {
            $app->method('response')->willReturn($response);
        }

        return $app;
    }
}
