<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\View;

use PHPUnit\Framework\TestCase;

/** El puente WebMCP empaquetado (0.2.2) no coloca pedidos: sin llamadas a payment-information. */
final class WebmcpBridgeBundleContractTest extends TestCase
{
    private function bundle(): string
    {
        return (string)file_get_contents(__DIR__ . '/../../../view/frontend/web/js/webmcp-bridge.min.js');
    }

    public function testBundleNeverReferencesPaymentInformation(): void
    {
        self::assertSame(0, substr_count($this->bundle(), 'payment-information'));
        self::assertSame(0, substr_count($this->bundle(), 'shipping-information'));
        self::assertSame(0, substr_count($this->bundle(), '/order'));
    }

    public function testBundleIsVersion022AndSearchesByGraphqlNotRestProducts(): void
    {
        $js = $this->bundle();
        self::assertStringContainsString('0.2.2', $js);
        self::assertStringContainsString('/graphql', $js);
        self::assertStringNotContainsString('/V1/products', $js);
        self::assertStringContainsString('requires_buyer_confirmation', $js);
        self::assertStringContainsString("independent of the store's cart", $js);
    }
}
