<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Observer;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Trusteed\AgenticCommerce\Observer\CheckoutSubmitBefore;
use Trusteed\AgenticCommerce\Service\AgentTokenVerifier;
use Trusteed\AgenticCommerce\Service\BrowserAgentSignature;
use Trusteed\AgenticCommerce\Service\BrowserSignatureSessionStore;
use Trusteed\AgenticCommerce\Service\EnforcementClient;

/** Al crear el pedido sin firma, la atribución verificada de la misma sesión y el mismo quote sigue valiendo. */
final class CheckoutSubmitBeforeSessionSignatureTest extends TestCase
{
    private const WBA = 'wba:https://agent.example#k1';

    private CheckoutSession $session;
    private BrowserSignatureSessionStore $store;
    /** @var list<string> */
    private array $infoLogs = [];
    private ?object $order = null;

    protected function setUp(): void
    {
        $this->infoLogs = [];
        $this->order = new class { public array $d = []; public function setData($k, $v = null) { $this->d[$k] = $v; return $this; } };
        $this->session  = new class extends CheckoutSession {
            public function getQuoteId() { return 'q-1'; }
        };
        $this->store = new BrowserSignatureSessionStore($this->session, $this->createMock(LoggerInterface::class), fn (): int => 1_800_000_000);
        $_COOKIE = $_POST = $_GET = [];
    }

    private function stored(): void
    {
        $this->store->record(['status' => 'verified', 'provider' => 'p', 'keyId' => 'k1', 'identity' => self::WBA]);
    }

    /** @param ?array{status:string,provider:string,keyId:string,identity:string} $current resultado de la petición actual (null = sin firma) */
    private function submit(string $mode, ?array $current, string $quoteId = 'q-1', array $headers = []): array
    {
        $captured = [];
        $enforcement = $this->createMock(EnforcementClient::class);
        $enforcement->method('evaluate')->willReturnCallback(function (array $p) use (&$captured): string {
            $captured = $p;
            return EnforcementClient::DECISION_ALLOW;
        });
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('info')->willReturnCallback(function (string $m): void { $this->infoLogs[] = $m; });
        $scope = new class($mode) implements ScopeConfigInterface {
            public function __construct(private readonly string $mode) {}
            public function getValue($path, $scopeType = 'default', $scopeCode = null)
            {
                return ['trusteed_general/general/merchant_id' => 'merchant-1', 'trusteed_general/features/browser_agent_signature_mode' => $this->mode][$path] ?? null;
            }
            public function isSetFlag($path, $scopeType = 'default', $scopeCode = null) { return false; }
        };
        $sig = new class($current, $mode) extends BrowserAgentSignature {
            public function __construct(private readonly ?array $r, private readonly string $m) {}
            public function mode(): string { return $this->m; }
            public function resolve(array $headers, string $method, string $pathAndQuery): ?array { return $this->r; }
        };
        $request = new class($headers) implements RequestInterface {
            public function __construct(private readonly array $h) {}
            public function getParam($key, $defaultValue = null) { return $defaultValue; }
            public function getHeader($name, $default = false) { return $this->h[strtolower($name)] ?? $default; }
            public function getMethod() { return 'POST'; }
            public function getRequestUri() { return '/rest/V1/guest-carts/x/payment-information'; }
        };
        $observer = new CheckoutSubmitBefore(
            $this->session,
            new AgentTokenVerifier($logger),
            $enforcement,
            $scope,
            $logger,
            $this->createMock(CacheInterface::class),
            $this->createMock(CategoryRepositoryInterface::class),
            null,
            $request,
            $sig,
            $this->store
        );
        $quote = new class($quoteId) extends Quote {
            public function __construct(private readonly string $qid) {}
            public function getQuoteCurrencyCode() { return 'EUR'; }
            public function getId() { return $this->qid; }
            public function getBillingAddress() { return null; }
            public function getShippingAddress() { return null; }
            public function getCustomer() { return null; }
        };
        $quote->grandTotal = 50.0;
        $event = new class($quote, $this->order) extends Observer {
            public function __construct(private readonly Quote $quote, private readonly object $order) {}
            public function getEvent()
            {
                return new class($this->quote, $this->order) {
                    public function __construct(private readonly Quote $quote, private readonly object $order) {}
                    public function getData($key) { return $key === 'quote' ? $this->quote : ($key === 'order' ? $this->order : null); }
                };
            }
        };
        $observer->execute($event);
        return $captured;
    }

    private static function res(string $status): array
    {
        return ['status' => $status, 'provider' => 'p', 'keyId' => 'k9', 'identity' => $status === 'verified' ? 'wba:https://other.example#k9' : ''];
    }

    public function testUnsignedOrderReusesStoredAttributionInEnforce(): void
    {
        $this->stored();
        $p = $this->submit('enforce', null);
        self::assertSame(self::WBA, $p['agentId']);
        self::assertSame('verified_signature', $p['agentIdentityLevel']);
        self::assertSame('agentic_endpoint', $p['endpointClass']);
        self::assertNotEmpty(array_filter($this->infoLogs, static fn (string $m) => str_contains($m, 'source=earlier_request_in_session')));
    }

    public function testOrderRequestSignatureIsLabelledOrderRequest(): void
    {
        $p = $this->submit('enforce', self::res('verified'));
        self::assertSame('wba:https://other.example#k9', $p['agentId']);
        self::assertNotEmpty(array_filter($this->infoLogs, static fn (string $m) => str_contains($m, 'source=order_request')));
    }

    public function testOtherQuoteGetsNoAttribution(): void
    {
        $this->stored();
        $p = $this->submit('enforce', null, 'q-2');
        self::assertNull($p['agentId']);
        self::assertArrayNotHasKey('agentIdentityLevel', $p);
    }

    public function testNothingStoredMeansNoAttribution(): void
    {
        $p = $this->submit('enforce', null);
        self::assertNull($p['agentId']);
        self::assertArrayNotHasKey('agentIdentityLevel', $p);
    }

    public function testObserveAndOffNeverReclassifyFromSession(): void
    {
        $this->stored();
        foreach (['observe', 'off'] as $mode) {
            $p = $this->submit($mode, null);
            self::assertNull($p['agentId'], $mode);
            self::assertArrayNotHasKey('agentIdentityLevel', $p);
        }
    }

    public function testSpoofedOnOrderDeletesStoredAndIsAnonymousAgent(): void
    {
        $this->stored();
        $p = $this->submit('enforce', self::res('spoofed'));
        self::assertNull($p['agentId']);
        self::assertSame('agentic_endpoint', $p['endpointClass']);
        self::assertNull($this->store->recall('q-1'));
    }

    public function testUnverifiedOnOrderKeepsStoredButDoesNotPromoteIt(): void
    {
        $this->stored();
        $p = $this->submit('enforce', self::res('unverified'));
        self::assertNull($p['agentId']);
        self::assertNotNull($this->store->recall('q-1'));
    }

    public function testForgedCookieHeaderPostGetCannotFabricateAttribution(): void
    {
        $forged = json_encode(['identity' => 'wba:https://evil.example#k', 'quoteId' => 'q-1', 'at' => 1_800_000_000]);
        $_COOKIE['trusteed_browser_signature'] = $forged;
        $_POST['trusteed_browser_signature']   = $forged;
        $_GET['trusteed_browser_signature']    = $forged;
        $p = $this->submit('enforce', null, 'q-1', [
            'x-trusteed-browser-signature' => $forged,
            'x-trusteed-agent-did'         => 'wba:https://evil.example#k',
        ]);
        self::assertNull($p['agentId']);
        self::assertArrayNotHasKey('agentIdentityLevel', $p);
    }

    private function trace(): ?array
    {
        $raw = $this->order->d['trusteed_browser_signature'] ?? null;
        return $raw === null ? null : json_decode($raw, true);
    }

    public function testOrderRequestSignatureIsStampedOnTheOrder(): void
    {
        foreach (['observe', 'enforce'] as $mode) {
            $this->order->d = [];
            $this->submit($mode, self::res('verified'));
            self::assertSame(['status' => 'verified', 'provider' => 'p', 'keyId' => 'k9', 'source' => 'order_request'], $this->trace(), $mode);
        }
    }

    public function testSessionSignatureIsStampedWithVerifiedAtInObserveAndEnforce(): void
    {
        $this->stored();
        foreach (['observe', 'enforce'] as $mode) {
            $this->order->d = [];
            $this->submit($mode, null);
            $t = $this->trace();
            self::assertSame('earlier_request_in_session', $t['source'], $mode);
            self::assertSame('verified', $t['status']);
            self::assertSame('k1', $t['keyId']);
            self::assertSame('2027-01-15T08:00:00Z', $t['verifiedAt']);
        }
    }

    public function testOffAndNoSignatureStampNothing(): void
    {
        $this->stored();
        $this->submit('off', self::res('verified'));
        self::assertNull($this->trace());
        $this->store->recall('zzz');
        $this->session->unsetData('trusteed_browser_signature');
        $this->submit('enforce', null);
        self::assertNull($this->trace());
    }

    public function testSpoofedOnOrderIsStampedAsSpoofedNeverAsVerified(): void
    {
        $this->submit('enforce', self::res('spoofed'));
        self::assertSame('spoofed', $this->trace()['status']);
    }

    public function testApiErrorOnOrderFallsBackToStoredAttribution(): void
    {
        $this->stored();
        $p = $this->submit('enforce', ['status' => 'error', 'provider' => '', 'keyId' => '', 'identity' => '']);
        self::assertSame(self::WBA, $p['agentId']);
        self::assertSame('earlier_request_in_session', $this->trace()['source']);
    }

    public function testApiErrorWithNothingStoredStampsNothing(): void
    {
        $p = $this->submit('enforce', ['status' => 'error', 'provider' => '', 'keyId' => '', 'identity' => '']);
        self::assertNull($p['agentId']);
        self::assertNull($this->trace());
    }
}
