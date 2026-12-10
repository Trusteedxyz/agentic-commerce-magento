<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Observer;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Trusteed\AgenticCommerce\Observer\BrowserSignaturePredispatch;
use Trusteed\AgenticCommerce\Service\BrowserAgentSignature;
use Trusteed\AgenticCommerce\Service\BrowserSignatureSessionStore;

final class BrowserSignaturePredispatchTest extends TestCase
{
    private function request(array $headers, bool $cookie = true): RequestInterface
    {
        return new class($headers, $cookie) implements RequestInterface {
            public function __construct(private readonly array $h, private readonly bool $cookie) {}
            public function getCookie($name = null, $default = null) { return $this->cookie && $name === 'PHPSESSID' ? 'abc' : $default; }
            public function getParam($key, $defaultValue = null) { return $defaultValue; }
            public function getHeader($name, $default = false) { return $this->h[strtolower($name)] ?? $default; }
            public function getMethod() { return 'GET'; }
            public function getRequestUri() { return '/checkout/'; }
        };
    }

    private const SIGNED = [
        'signature-input' => 'sig1=("@authority");keyid="k1"',
        'signature'       => 'sig1=:YWJj:',
        'signature-agent' => '"https://agent.example"',
    ];

    /** @return array{0:BrowserSignaturePredispatch,1:CheckoutSession,2:object} */
    private function build(array $headers, ?array $apiResult, string $mode = 'observe', bool $cookie = true, ?string $quote = 'q-1'): array
    {
        $session = new class($quote) extends CheckoutSession {
            public int $reads = 0;
            public function __construct(private readonly ?string $q) {}
            public function getQuoteId() { $this->reads++; return $this->q; }
            public function getData($key = '', $index = null) { $this->reads++; return parent::getData($key, $index); }
        };
        $sig = new class($apiResult, $mode) extends BrowserAgentSignature {
            public int $calls = 0;
            public function __construct(private readonly ?array $r, private readonly string $m) {}
            public function mode(): string { return $this->m; }
            public function resolve(array $headers, string $method, string $pathAndQuery): ?array { $this->calls++; return $this->r; }
        };
        $store = new BrowserSignatureSessionStore($session, $this->createMock(LoggerInterface::class), fn (): int => 1_800_000_000);
        $obs = new BrowserSignaturePredispatch($this->request($headers, $cookie), $sig, $store, $this->createMock(LoggerInterface::class));
        return [$obs, $session, $sig, $store];
    }

    private static function verified(): array
    {
        return ['status' => 'verified', 'provider' => 'p', 'keyId' => 'k1', 'identity' => 'wba:https://agent.example#k1'];
    }

    public function testUnsignedRequestTouchesNothing(): void
    {
        [$obs, $session, $sig] = $this->build([], self::verified());
        $obs->execute(new Observer());
        self::assertSame(0, $sig->calls);
        self::assertSame(0, $session->reads, 'sin firma no se toca ni la sesión');
    }

    public function testPartialSignatureHeadersAreNotSigned(): void
    {
        [$obs, , $sig] = $this->build(['signature' => 'sig1=:YWJj:'], self::verified());
        $obs->execute(new Observer());
        self::assertSame(0, $sig->calls);
    }

    public function testSignedVerifiedIsStored(): void
    {
        [$obs, , $sig, $store] = $this->build(self::SIGNED, self::verified());
        $obs->execute(new Observer());
        self::assertSame(1, $sig->calls);
        self::assertSame('wba:https://agent.example#k1', $store->recall('q-1')['identity']);
    }

    public function testSignedSpoofedIsNotStored(): void
    {
        [$obs, , , $store] = $this->build(self::SIGNED, ['status' => 'spoofed', 'provider' => '', 'keyId' => '', 'identity' => '']);
        $obs->execute(new Observer());
        self::assertNull($store->recall('q-1'));
    }

    public function testOffModeDoesNothing(): void
    {
        [$obs, $session, $sig] = $this->build(self::SIGNED, self::verified(), 'off');
        $obs->execute(new Observer());
        self::assertSame(0, $sig->calls);
        self::assertSame(0, $session->reads);
    }

    public function testBudgetExhaustedSkipsVerification(): void
    {
        [$obs, , $sig] = $this->build(self::SIGNED, self::verified());
        for ($i = 0; $i < 15; $i++) {
            $obs->execute(new Observer());
        }
        self::assertSame(BrowserSignatureSessionStore::MAX_VERIFICATIONS, $sig->calls);
    }

    public function testApiOutageIsCountedAndNeverBreaksTheRequest(): void
    {
        [$obs, , , $store] = $this->build(self::SIGNED, ['status' => 'error', 'provider' => '', 'keyId' => '', 'identity' => '']);
        $obs->execute(new Observer());
        self::assertNull($store->recall('q-1'));
    }

    public function testNoSessionCookieMeansNoApiCallAndNoSessionAccess(): void
    {
        [$obs, $session, $sig] = $this->build(self::SIGNED, self::verified(), 'observe', false);
        for ($i = 0; $i < 20; $i++) {
            $obs->execute(new Observer());
        }
        self::assertSame(0, $sig->calls);
        self::assertSame(0, $session->reads, 'sin cookie no se abre ni se lee la sesión');
    }

    public function testCookieWithoutActiveQuoteMeansNoApiCall(): void
    {
        [$obs, , $sig] = $this->build(self::SIGNED, self::verified(), 'observe', true, null);
        $obs->execute(new Observer());
        self::assertSame(0, $sig->calls);
    }
}
