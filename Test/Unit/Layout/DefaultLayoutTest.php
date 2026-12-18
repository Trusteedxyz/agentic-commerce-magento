<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Layout;

use PHPUnit\Framework\TestCase;

/**
 * A <block>/<container> directly under <body> has no parent container, so Magento never prints it
 * (the WebMCP bridge was lost this way). Every layout must nest them inside a referenceContainer.
 */
final class DefaultLayoutTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../view';

    /** @return list<string> */
    private function layouts(): array
    {
        return glob(self::ROOT . '/*/layout/*.xml') ?: [];
    }

    public function testLayoutsAreFound(): void
    {
        self::assertGreaterThanOrEqual(12, count($this->layouts()));
    }

    public function testNoBlockOrContainerIsADirectChildOfBody(): void
    {
        foreach ($this->layouts() as $file) {
            $xml = simplexml_load_file($file);
            self::assertNotFalse($xml, $file);
            foreach ($xml->body->children() ?? [] as $child) {
                self::assertNotContains(
                    $child->getName(),
                    ['block', 'container'],
                    basename($file) . ': <' . $child->getName() . ' name="' . $child['name'] . '"> hangs directly under <body>'
                );
            }
        }
    }

    public function testWebmcpBridgeIsInBeforeBodyEndAndKeepsItsFlag(): void
    {
        $xml = simplexml_load_file(self::ROOT . '/frontend/layout/default.xml');
        $nodes = $xml->xpath('//referenceContainer[@name="before.body.end"]/block[@name="trusteed.webmcp.bridge"]');
        self::assertCount(1, $nodes);
        self::assertSame('trusteed_general/features/webmcp_enabled', (string)$nodes[0]['ifconfig']);
        self::assertNull($nodes[0]['before']);
    }
}
