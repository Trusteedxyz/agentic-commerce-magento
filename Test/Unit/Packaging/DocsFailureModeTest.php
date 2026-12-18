<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Packaging;

use PHPUnit\Framework\TestCase;

/**
 * Las guías describen el modo de fallo como el código lo implementa: el asistente no escribe failure_mode
 * y `observe` solo deja pasar pedidos de agentes (el humano nunca se bloquea por una caída).
 */
final class DocsFailureModeTest extends TestCase
{
    private const DOCS = __DIR__ . '/../../../docs/';

    /** @return array<string, array{string}> */
    public static function manuals(): array
    {
        return ['en' => ['REFERENCE_MANUAL.md'], 'es' => ['REFERENCE_MANUAL_ES.md']];
    }

    /** @return array<string, array{string}> */
    public static function guides(): array
    {
        return ['en' => ['USER_GUIDE.md'], 'es' => ['USER_GUIDE_ES.md']];
    }

    /** @dataProvider manuals */
    public function testManualDoesNotClaimWizardWritesFailureMode(string $file): void
    {
        $md = (string) file_get_contents(self::DOCS . $file);
        self::assertDoesNotMatchRegularExpression('/^###\s+(Enforcement paths|Rutas de cumplimiento)\s*\(/mi', $md);
        self::assertStringContainsString('config:set trusteed/enforcement/failure_mode', $md);
    }

    /** @dataProvider guides */
    public function testGuideDoesNotSayObserveAllowsAllOrders(string $file): void
    {
        $md = (string) file_get_contents(self::DOCS . $file);
        self::assertDoesNotMatchRegularExpression('/`observe`[^\n]*(all orders|todos los pedidos)/i', $md);
        self::assertDoesNotMatchRegularExpression('/(agent identity|identidad de agente)[^\n]*(copy|copia)/i', $md);
    }
}
