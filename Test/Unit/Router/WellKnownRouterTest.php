<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Router;

require_once __DIR__ . '/../stubs/MagentoWebmcpStubs.php';
require_once __DIR__ . '/../stubs/MagentoLlmsStubs.php';
require_once __DIR__ . '/../../../Controller/Wellknown/McpManifest.php';
require_once __DIR__ . '/../../../Controller/Wellknown/UcpProfile.php';
require_once __DIR__ . '/../../../Controller/Wellknown/AgentCard.php';
require_once __DIR__ . '/../../../Controller/Wellknown/LlmsTxt.php';
require_once __DIR__ . '/../../../Router/WellKnownRouter.php';

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use PHPUnit\Framework\TestCase;
use Trusteed\AgenticCommerce\Controller\Wellknown\AgentCard;
use Trusteed\AgenticCommerce\Controller\Wellknown\LlmsTxt;
use Trusteed\AgenticCommerce\Router\WellKnownRouter;

final class WellKnownRouterTest extends TestCase
{
    protected function setUp(): void
    {
        if (!\defined('TRUSTEED_MAGENTO_UNIT_STUBS')) {
            self::markTestSkipped('arnés de stubs locales; con el framework real no aplica');
        }
    }

    private function match(string $path, string $merchantId): ?object
    {
        $request = new class ($path) implements RequestInterface {
            public function __construct(private string $p) {}
            public function getParam($key, $defaultValue = null) { return $defaultValue; }
            public function getPathInfo() { return $this->p; }
            public function setModuleName($v) { return $this; }
            public function setControllerName($v) { return $this; }
            public function setActionName($v) { return $this; }
        };
        $cfg = new class ($merchantId) implements ScopeConfigInterface {
            public function __construct(private string $m) {}
            public function getValue($path, $scopeType = 'default', $scopeCode = null) { return $this->m; }
            public function isSetFlag($path, $scopeType = 'default', $scopeCode = null) { return false; }
        };
        return (new WellKnownRouter(new ActionFactory(), $cfg))->match($request);
    }

    public function testLlmsTxtIsLeftToTheCmsWhenNotConnected(): void
    {
        self::assertNull($this->match('/llms.txt', ''));
        self::assertNull($this->match('/llms.txt', '   '));
    }

    public function testLlmsTxtIsServedWhenConnected(): void
    {
        self::assertSame(LlmsTxt::class, $this->match('/llms.txt', 'm1')->class);
    }

    public function testWellKnownPathsDoNotDependOnMerchantId(): void
    {
        self::assertNotNull($this->match('/.well-known/mcp.json', ''));
        self::assertNotNull($this->match('/.well-known/ucp', ''));
        self::assertNull($this->match('/other', 'm1'));
    }

    public function testAgentCardIsLeftTo404WhenNotConnected(): void
    {
        self::assertNull($this->match('/.well-known/agent-card.json', ''));
        self::assertNull($this->match('/.well-known/agent-card.json', '  '));
    }

    public function testAgentCardIsServedWhenConnected(): void
    {
        self::assertSame(AgentCard::class, $this->match('/.well-known/agent-card.json', 'm1')->class);
    }
}
