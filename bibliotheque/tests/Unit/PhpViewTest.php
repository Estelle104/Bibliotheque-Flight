<?php

declare(strict_types=1);

namespace Tests\Unit;

use flight\template\View;
use PHPUnit\Framework\TestCase;

class PhpViewTest extends TestCase
{
    public function testLoginViewRendersWithPhpAndEscapesDynamicValues(): void
    {
        $view = new View(dirname(__DIR__, 2) . '/app/views');
        $view->preserveVars = false;
        $view->set([
            'base_url' => '/library/',
            'csp_nonce' => 'test-nonce',
            'csrf_token' => 'test-csrf-token',
            'is_authenticated' => false,
            'escape' => static function ($value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            },
        ]);

        ob_start();
        $view->render('auth/login', ['erreur' => '<script>alert(1)</script>']);
        $html = ob_get_clean();

        self::assertIsString($html);
        self::assertStringContainsString('<title>Connexion — Bibliothèque</title>', $html);
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        self::assertStringNotContainsString('<script>alert(1)</script>', $html);
        self::assertStringContainsString('action="/library/login"', $html);
        self::assertStringContainsString('value="test-csrf-token"', $html);
    }
}
