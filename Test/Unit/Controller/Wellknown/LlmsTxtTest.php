<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Controller\Wellknown;

require_once __DIR__ . '/../../stubs/MagentoWebmcpStubs.php';
require_once __DIR__ . '/../../stubs/MagentoLlmsStubs.php';
require_once __DIR__ . '/../../../../Controller/Wellknown/LlmsTxt.php';

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;
use Trusteed\AgenticCommerce\Controller\Wellknown\LlmsTxt;

final class LlmsTxtTest extends TestCase
{
    /** @var list<array{0:mixed,1:mixed}> */
    private array $baseUrlCalls = [];

    private function run_(string $merchant, bool $webmcp, string $name = "Acme\nShop  ", string $storeInfoName = ''): \Magento\Framework\Controller\Result\Raw
    {
        $calls = &$this->baseUrlCalls;
        $store = new class ($name, $calls) {
            public function __construct(private string $n, private array &$calls) {}
            public function getName() { return $this->n; }
            public function getBaseUrl($type = 'link', $secure = null) { $this->calls[] = [$type, $secure]; return 'https://shop.example/'; }
        };
        $cfg = new class ($merchant, $webmcp, $storeInfoName) implements ScopeConfigInterface {
            public function __construct(private string $m, private bool $w, private string $info) {}
            public function getValue($path, $scopeType = 'default', $scopeCode = null)
            {
                return $path === 'general/store_information/name' && $scopeType === 'store' ? $this->info : $this->m;
            }
            public function isSetFlag($path, $scopeType = 'default', $scopeCode = null) { return $this->w; }
        };
        $sm = new class ($store) implements StoreManagerInterface {
            public function __construct(private object $s) {}
            public function getStore($storeId = null) { return $this->s; }
            public function getStores($withDefault = false, $codeKey = false) { return []; }
            public function getWebsite($websiteId = null) { return null; }
        };
        return (new LlmsTxt(new RawFactory(), $cfg, $sm))->execute();
    }

    protected function setUp(): void
    {
        if (!\defined('TRUSTEED_MAGENTO_UNIT_STUBS')) {
            self::markTestSkipped('arnés de stubs locales; con el framework real no aplica');
        }
    }

    public function testNotConnectedIs404(): void
    {
        $r = $this->run_('  ', true);
        self::assertSame(404, $r->code);
        self::assertSame('', $r->contents);
    }

    public function testConnectedServesPlainTextWithLinks(): void
    {
        $r = $this->run_('m1', false);
        self::assertSame(200, $r->code);
        self::assertStringStartsWith('text/plain', $r->headers['Content-Type']);
        self::assertStringStartsWith("# Acme Shop\n", $r->contents);
        self::assertStringContainsString('https://shop.example/.well-known/mcp.json', $r->contents);
        self::assertStringContainsString('https://shop.example/.well-known/ucp', $r->contents);
        self::assertStringContainsString('- [Agent card](https://shop.example/.well-known/agent-card.json):', $r->contents);
        self::assertStringNotContainsString('WebMCP', $r->contents);
        self::assertSame('nosniff', $r->headers['X-Content-Type-Options']);
    }

    public function testDiscoveryListsPurchaseSkill(): void
    {
        $r = $this->run_('m1', false);
        self::assertStringContainsString(
            "\n- [Purchase skill](https://trusteed.xyz/skills/buy-on-trusteed/SKILL.md): step-by-step guide to buying through Trusteed's tools (Agent Skills format).\n",
            $r->contents
        );
    }

    public function testNameComesFromStoreInformationFirst(): void
    {
        $r = $this->run_('m1', false, 'View Name', "  Real\n Shop ");
        self::assertStringStartsWith("# Real Shop\n", $r->contents);
    }

    public function testNameFallsBackToViewNameThenUrl(): void
    {
        self::assertStringStartsWith("# View Name\n", $this->run_('m1', false, 'View Name')->contents);
        self::assertStringStartsWith("# https://shop.example\n", $this->run_('m1', false, ' ')->contents);
    }

    public function testBaseUrlIsRequestedAsSecureLinkUrl(): void
    {
        $this->baseUrlCalls = [];
        $this->run_('m1', false);
        self::assertSame([['link', true]], $this->baseUrlCalls);
    }

    public function testWebmcpOnlyListedWhenActive(): void
    {
        self::assertStringContainsString('WebMCP bridge is active', $this->run_('m1', true)->contents);
    }

    public function testNoOverclaim(): void
    {
        foreach ([false, true] as $w) {
            $c = strtolower($this->run_('m1', $w)->contents);
            foreach (['price', 'sell more', 'increase sales', 'universal', 'every order', 'receipt', 'x402', 'a2a', 'visa', '€', '$'] as $bad) {
                self::assertStringNotContainsString($bad, $c, $bad);
            }
        }
    }

    public function testRouterMapsLlmsTxt(): void
    {
        $src = (string)file_get_contents(__DIR__ . '/../../../../Router/WellKnownRouter.php');
        self::assertStringContainsString("'/llms.txt' => LlmsTxt::class", $src);
    }
}
