<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class CsrfMiddleware
{
    /** @var Engine */
    private $app;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    public function issueToken(): string
    {
        $token = $this->session->get('csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('csrf_token', $token);
            $this->session->commit();
        }

        return $token;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        $data = $this->app->request()->data->getData();
        if (!$this->isValidToken($data['csrf_token'] ?? null)) {
            $this->app->response()->header('Content-Type', 'application/json');
            $this->app->halt(
                403,
                json_encode(
                    ['erreur' => 'Jeton de sécurité invalide. Rechargez la page puis réessayez.'],
                    JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                )
            );
        }
    }

    /**
     * @param mixed $candidate
     */
    private function isValidToken($candidate): bool
    {
        $token = $this->session->get('csrf_token');

        return is_string($candidate)
            && is_string($token)
            && $token !== ''
            && hash_equals($token, $candidate);
    }
}
