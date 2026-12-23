<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Controller\Wellknown;

require_once __DIR__ . '/../../stubs/MagentoWebmcpStubs.php';
require_once __DIR__ . '/../../stubs/MagentoLlmsStubs.php';
require_once __DIR__ . '/../../../../Model/Security/ApiBaseUrlValidator.php';
require_once __DIR__ . '/../../../../Model/Discovery/AgentCardRelay.php';
require_once __DIR__ . '/../../../../Controller/Wellknown/AgentCard.php';
require_once __DIR__ . '/../../Support/RelayDoubles.php';

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use PHPUnit\Framework\TestCase;
use Trusteed\AgenticCommerce\Controller\Wellknown\AgentCard;
use Trusteed\AgenticCommerce\Model\Discovery\AgentCardRelay;
use Trusteed\AgenticCommerce\Test\Unit\Support\RelayDoubles;
use Trusteed\AgenticCommerce\Model\Security\ApiBaseUrlValidator;

final class AgentCardTest extends TestCase
{
    public const MERCHANT = 'mrc-0000-secret-id';
    public const HOST = 'api.example-host.test';

    /** @var list<string> */
    private array $requested = [];
    private object $logger;

    protected function setUp(): void
    {
        if (!\defined('TRUSTEED_MAGENTO_UNIT_STUBS')) {
            self::markTestSkipped('arnés de stubs locales; con el framework real no aplica');
        }
        $this->requested = [];
    }

    /** @param array{code:int, body:string, headers?:array<string,string>} $api */
    private function run_(array $api, string $merchant = self::MERCHANT, bool $authorized = true, bool $busyLock = false): Raw
    {
        $requested = &$this->requested;
        $cfg = new class ($merchant) implements ScopeConfigInterface {
            public function __construct(private string $m) {}
            public function getValue($path, $scopeType = 'default', $scopeCode = null)
            {
                return $path === 'trusteed_general/general/api_base_url' ? 'https://' . AgentCardTest::HOST : $this->m;
            }
            public function isSetFlag($path, $scopeType = 'default', $scopeCode = null) { return false; }
        };
        $validator = new class ($cfg, $authorized) extends ApiBaseUrlValidator {
            public function __construct(ScopeConfigInterface $c, private bool $ok) { parent::__construct($c); }
            public function isAuthorized(string $url): array
            {
                return ['authorized' => $this->ok, 'host' => AgentCardTest::HOST, 'outcome' => 'x'];
            }
        };
        $logger = RelayDoubles::logger();
        $this->logger = $logger;
        $relay = RelayDoubles::relay(RelayDoubles::cache(), RelayDoubles::lock($busyLock), $logger, function (string $url) use (&$requested, $api): array {
            $requested[] = $url;
            return $api;
        });
        $ctrl = new AgentCard(new RawFactory(), $cfg, $validator, $relay);
        return $ctrl->execute();
    }

    private function assertUnavailable(Raw $r): void
    {
        self::assertSame(404, $r->code);
        self::assertSame('{"error":"agent_card_unavailable"}', $r->contents);
        self::assertSame('application/json', $r->headers['Content-Type']);
        self::assertSame('nosniff', $r->headers['X-Content-Type-Options']);
        self::assertSame('*', $r->headers['Access-Control-Allow-Origin']);
        self::assertSame('public, max-age=60', $r->headers['Cache-Control']);
        self::assertStringNotContainsString(self::MERCHANT, $r->contents);
        self::assertStringNotContainsString(self::HOST, $r->contents);
        self::assertStringNotContainsString('<', $r->contents);
        foreach ($this->logger->warnings as $l) {
            self::assertStringNotContainsString(self::MERCHANT, $l);
            self::assertStringNotContainsString(self::HOST, $l);
        }
    }

    public function testOkCopiesBodyByteForByte(): void
    {
        $body = "{\n \"name\" :  \"Acme\",\"b\":1.0, \"u\":\"\\u00e9\"}\n";
        $r = $this->run_(['code' => 200, 'body' => $body, 'headers' => ['X-JWS-Kid' => 'k1', 'X-Evil' => 'z']]);
        self::assertSame(200, $r->code);
        self::assertSame($body, $r->contents);
        self::assertSame('application/json', $r->headers['Content-Type']);
        self::assertSame('public, max-age=300', $r->headers['Cache-Control']);
        self::assertSame('nosniff', $r->headers['X-Content-Type-Options']);
        self::assertSame('*', $r->headers['Access-Control-Allow-Origin']);
        self::assertSame('k1', $r->headers['X-JWS-Kid']);
        self::assertArrayNotHasKey('X-Evil', $r->headers);
        self::assertSame(['https://' . self::HOST . '/.well-known/agent-card.json?store=' . self::MERCHANT], $this->requested);
    }

    public function testSignatureHeadersAreSanitised(): void
    {
        $r = $this->run_(['code' => 200, 'body' => '{}', 'headers' => ['X-JWS-Signature' => "a\r\nSet-Cookie: x"]]);
        self::assertSame('aSet-Cookie: x', $r->headers['X-JWS-Signature']);
    }

    /** @return array<string, array{0: array{code:int, body:string}}> */
    public static function failures(): array
    {
        return [
            'api 404' => [['code' => 404, 'body' => '{"x":1}']],
            'api 500' => [['code' => 500, 'body' => '{"x":1}']],
            'timeout' => [['code' => 0, 'body' => '']],
            'json array, not an object' => [['code' => 200, 'body' => '[1,2]']],
            'json scalar' => [['code' => 200, 'body' => '"x"']],
            'invalid json' => [['code' => 200, 'body' => '<html>nope</html>']],
            'empty 200' => [['code' => 200, 'body' => '']],
            'too big' => [['code' => 200, 'body' => '{"a":"' . str_repeat('x', AgentCardRelay::MAX_BYTES) . '"}']],
        ];
    }

    /** @dataProvider failures */
    public function testApiFailureIsJson404(array $api): void
    {
        $this->assertUnavailable($this->run_($api));
        self::assertCount(1, $this->logger->warnings);
    }

    public function testUnauthorizedHostIsNeverCalled(): void
    {
        $this->assertUnavailable($this->run_(['code' => 200, 'body' => '{}'], self::MERCHANT, false));
        self::assertSame([], $this->requested);
    }

    public function testMerchantIdIsUrlEncoded(): void
    {
        $this->run_(['code' => 200, 'body' => '{}'], 'a b&c');
        self::assertStringEndsWith('?store=a%20b%26c', $this->requested[0]);
    }

    public function testNoMerchantIdIs404Json(): void
    {
        $this->assertUnavailable($this->run_(['code' => 200, 'body' => '{}'], ' '));
        self::assertSame([], $this->requested);
    }

    public function testQueryStringCannotBypassTheCache(): void
    {
        $cache = RelayDoubles::cache();
        $calls = 0;
        $relay = RelayDoubles::relay($cache, RelayDoubles::lock(), RelayDoubles::logger(), function (string $u) use (&$calls): array {
            $calls++;
            return ['code' => 200, 'body' => '{"a":1}'];
        });
        $cfg = new class implements ScopeConfigInterface {
            public function getValue($path, $scopeType = 'default', $scopeCode = null)
            {
                return $path === 'trusteed_general/general/api_base_url' ? 'https://' . AgentCardTest::HOST : AgentCardTest::MERCHANT;
            }
            public function isSetFlag($path, $scopeType = 'default', $scopeCode = null) { return false; }
        };
        $validator = new class ($cfg) extends ApiBaseUrlValidator {
            public function isAuthorized(string $url): array { return ['authorized' => true, 'host' => 'h', 'outcome' => 'x']; }
        };
        $ctrl = new AgentCard(new RawFactory(), $cfg, $validator, $relay);
        foreach (['', 'x=1', 'x=2&store=other', 'cb=' . uniqid()] as $qs) {
            $_SERVER['QUERY_STRING'] = $qs;
            $_GET = [];
            parse_str($qs, $_GET);
            self::assertSame(200, $ctrl->execute()->code);
        }
        self::assertSame(1, $calls);
    }

    public function testControllerHasNoRequestDependency(): void
    {
        $params = array_map(
            static fn (\ReflectionParameter $p) => (string)$p->getType(),
            (new \ReflectionMethod(AgentCard::class, '__construct'))->getParameters()
        );
        foreach ($params as $t) {
            self::assertStringNotContainsString('Request', $t);
        }
    }

    public function testBusyLockWithEmptyCacheAnswersNoStoreAndDoesNotCallTheApi(): void
    {
        $r = $this->run_(['code' => 200, 'body' => '{"name":"card"}'], self::MERCHANT, true, true);
        self::assertSame(404, $r->code);
        self::assertSame('no-store', $r->headers['Cache-Control']);
        self::assertSame('{"error":"agent_card_unavailable"}', $r->contents);
        self::assertSame([], $this->requested);
    }
}
