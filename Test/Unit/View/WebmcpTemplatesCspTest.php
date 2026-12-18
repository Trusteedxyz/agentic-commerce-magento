<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\View;

use PHPUnit\Framework\TestCase;

/** Con la CSP estricta de Magento 2.4.7+ un <script> en linea sin nonce se bloquea: tiene que pasar por SecureHtmlRenderer. */
final class WebmcpTemplatesCspTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function templates(): array
    {
        return [
            'bridge' => ['bridge.phtml'],
            'checkout-tools' => ['checkout-tools.phtml'],
        ];
    }

    /** @dataProvider templates */
    public function testInlineScriptGoesThroughSecureRenderer(string $file): void
    {
        $src = (string)file_get_contents(__DIR__ . '/../../../view/frontend/templates/webmcp/' . $file);
        self::assertStringContainsString("\$secureRenderer->renderTag('script', [], \$js, false)", $src);
        self::assertSame(0, preg_match('/<script(?![^>]*\bsrc=)[^>]*>/i', $src), 'queda un <script> en linea sin nonce');
    }
}
