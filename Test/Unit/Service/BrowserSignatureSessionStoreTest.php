<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Service;

use Magento\Checkout\Model\Session as CheckoutSession;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Trusteed\AgenticCommerce\Service\BrowserSignatureSessionStore;

/**
 * Atribución de una firma RFC 9421 verificada en una petición anterior de la MISMA sesión del servidor.
 * La sesión es un array en memoria; nada de lo que controla el cliente (cookie, cabecera, POST, GET) entra.
 */
final class BrowserSignatureSessionStoreTest extends TestCase
{
    private int $now = 1_800_000_000;
    private CheckoutSession $session;
    private BrowserSignatureSessionStore $store;

    protected function setUp(): void
    {
        $this->now     = 1_800_000_000;
        $this->session = $this->newSession('q-1');
        $this->store   = $this->newStore($this->session);
        $_COOKIE = $_POST = $_GET = $_SERVER['HTTP_X_TRUSTEED_BROWSER_SIGNATURE'] = [];
    }

    protected function tearDown(): void
    {
        $_COOKIE = $_POST = $_GET = [];
        unset($_SERVER['HTTP_X_TRUSTEED_BROWSER_SIGNATURE']);
    }

    private function newSession(?string $quoteId): CheckoutSession
    {
        return new class($quoteId) extends CheckoutSession {
            public function __construct(public ?string $quoteId) {}
            public function getQuoteId() { return $this->quoteId; }
        };
    }

    private function newStore(CheckoutSession $session): BrowserSignatureSessionStore
    {
        return new BrowserSignatureSessionStore($session, $this->createMock(LoggerInterface::class), fn (): int => $this->now);
    }

    /** @return array{status:string, provider:string, keyId:string, identity:string} */
    private static function res(string $status = 'verified', string $key = 'k1'): array
    {
        return ['status' => $status, 'provider' => 'openai', 'keyId' => $key, 'identity' => $status === 'verified' ? 'wba:https://agent.example#' . $key : ''];
    }

    public function testVerifiedIsStoredAndRecalledWithSourceAndTimestamp(): void
    {
        $this->store->record(self::res());
        $this->now += 60;
        $got = $this->store->recall('q-1');
        self::assertSame('verified', $got['status']);
        self::assertSame('wba:https://agent.example#k1', $got['identity']);
        self::assertSame(BrowserSignatureSessionStore::SOURCE_EARLIER, $got['source']);
        self::assertSame('earlier_request_in_session', $got['source']);
        self::assertSame(gmdate('Y-m-d\TH:i:s\Z', 1_800_000_000), $got['verifiedAt']);
    }

    public function testNothingStoredMeansNothingRecalled(): void
    {
        self::assertNull($this->store->recall('q-1'));
    }

    public function testTtl29MinutesYes31No(): void
    {
        self::assertSame(1800, BrowserSignatureSessionStore::SESSION_TTL_SECONDS);
        $this->store->record(self::res());
        $this->now += 29 * 60;
        self::assertNotNull($this->store->recall('q-1'));
        $this->now += 2 * 60;
        self::assertNull($this->store->recall('q-1'));
        // caducada ⇒ borrada: ni retrocediendo el reloj reaparece
        $this->now -= 10 * 60;
        self::assertNull($this->store->recall('q-1'));
    }

    public function testOtherQuoteDoesNotCount(): void
    {
        $this->store->record(self::res());
        self::assertNull($this->store->recall('q-2'));
        self::assertNull($this->store->recall(null));
    }

    public function testEntryWithoutQuoteIsNeverReusable(): void
    {
        $store = $this->newStore($this->newSession(null));
        $store->record(self::res());
        self::assertNull($store->recall('q-1'));
        self::assertNull($store->recall(null));
    }

    public function testQuoteContentChangeDoesNotInvalidateBecauseOnlyTheIdCounts(): void
    {
        $this->store->record(self::res());
        self::assertNotNull($this->store->recall('q-1'));
        self::assertNotNull($this->store->recall('q-1'));
    }

    /** @dataProvider nonVerified */
    public function testOnlyVerifiedIsStored(string $status): void
    {
        $r = self::res($status);
        $r['identity'] = 'wba:https://agent.example#k1'; // aunque traiga identidad, sin `verified` no se guarda
        $this->store->record($r);
        self::assertNull($this->store->recall('q-1'));
    }

    public static function nonVerified(): array
    {
        return [['spoofed'], ['unverified'], ['skipped'], ['error']];
    }

    public function testVerifiedWithoutIdentityIsNotStored(): void
    {
        $r = self::res();
        $r['identity'] = '';
        $this->store->record($r);
        self::assertNull($this->store->recall('q-1'));
    }

    public function testSpoofedDeletesStored(): void
    {
        $this->store->record(self::res());
        $this->store->record(self::res('spoofed'));
        self::assertNull($this->store->recall('q-1'));
    }

    /** @dataProvider keepers */
    public function testUnverifiedOrErrorNeitherDeletesNorChanges(string $status): void
    {
        $this->store->record(self::res());
        $this->store->record(self::res($status, 'other'));
        self::assertSame('wba:https://agent.example#k1', $this->store->recall('q-1')['identity']);
    }

    public static function keepers(): array
    {
        return [['unverified'], ['error'], ['skipped']];
    }

    public function testAnotherVerifiedAgentReplacesTheStoredOne(): void
    {
        $this->store->record(self::res('verified', 'k1'));
        $this->now += 100;
        $this->store->record(self::res('verified', 'k2'));
        $got = $this->store->recall('q-1');
        self::assertSame('wba:https://agent.example#k2', $got['identity']);
        self::assertSame(gmdate('Y-m-d\TH:i:s\Z', 1_800_000_100), $got['verifiedAt']);
    }

    public function testVerificationBudgetIsTenPerTenMinutes(): void
    {
        self::assertSame(10, BrowserSignatureSessionStore::MAX_VERIFICATIONS);
        self::assertSame(600, BrowserSignatureSessionStore::WINDOW_SECONDS);
        for ($i = 0; $i < 10; $i++) {
            self::assertTrue($this->store->budgetAvailable());
            $this->store->countAttempt();
        }
        self::assertFalse($this->store->budgetAvailable());
        $this->now += 599;
        self::assertFalse($this->store->budgetAvailable());
        $this->now += 2;
        self::assertTrue($this->store->budgetAvailable(), 'ventana nueva');
    }

    public function testForgedClientInputsNeverCreateAttribution(): void
    {
        $forged = json_encode(['identity' => 'wba:https://evil.example#k', 'quoteId' => 'q-1', 'at' => $this->now]);
        $_COOKIE['trusteed_browser_signature'] = $forged;
        $_COOKIE['trusteed_browser_agent_signature'] = $forged;
        $_POST['trusteed_browser_signature'] = $forged;
        $_GET['trusteed_browser_signature'] = $forged;
        $_SERVER['HTTP_X_TRUSTEED_BROWSER_SIGNATURE'] = $forged;
        self::assertNull($this->store->recall('q-1'));
    }

    public function testSessionIsOnlyWrittenAfterVerifiedRecord(): void
    {
        $session = new class extends CheckoutSession {
            public int $writes = 0;
            public function getQuoteId() { return 'q-1'; }
            public function setData($key, $value = null) { $this->writes++; return parent::setData($key, $value); }
        };
        $store = $this->newStore($session);
        $store->recall('q-1');
        $store->budgetAvailable();
        foreach (['spoofed', 'unverified', 'error', 'skipped'] as $s) {
            $store->record(self::res($s));
        }
        self::assertSame(0, $session->writes);
        $store->record(self::res());
        self::assertSame(1, $session->writes);
    }
}
