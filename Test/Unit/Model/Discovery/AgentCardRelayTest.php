<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Model\Discovery;

require_once __DIR__ . '/../../stubs/MagentoWebmcpStubs.php';
require_once __DIR__ . '/../../../../Model/Discovery/AgentCardRelay.php';
require_once __DIR__ . '/../../Support/RelayDoubles.php';

use PHPUnit\Framework\TestCase;
use Trusteed\AgenticCommerce\Model\Discovery\AgentCardRelay;
use Trusteed\AgenticCommerce\Test\Unit\Support\RelayDoubles;

/** Server-side cache of the agent card: what protects the central API from a flood of anonymous GETs. */
final class AgentCardRelayTest extends TestCase
{
    private const BASE = 'https://api.example-host.test';
    private const T0 = 1_000_000;

    /** @var list<string> */
    private array $calls = [];
    private $cache;
    private $lock;
    private $logger;
    /** @var array{code:int, body:string, headers?:array<string,string>} */
    private array $api = ['code' => 200, 'body' => '{"name":"card"}', 'headers' => ['X-JWS-Kid' => 'k']];

    private function relay(bool $busyLock = false, ?callable $onLock = null): AgentCardRelay
    {
        $this->cache = $this->cache ?? RelayDoubles::cache();
        $this->lock = RelayDoubles::lock($busyLock, $onLock);
        $this->logger = $this->logger ?? RelayDoubles::logger();
        return RelayDoubles::relay($this->cache, $this->lock, $this->logger, function (string $url): array {
            $this->calls[] = $url;
            return $this->api;
        });
    }

    public function testValidCardIsCachedFor300SecondsWithItsHeaders(): void
    {
        $r = $this->relay();
        $first = $r->fetch(self::BASE, 'store-1', true, self::T0);
        self::assertTrue($first['ok']);
        self::assertSame(['X-JWS-Kid' => 'k'], $first['headers']);
        $again = $r->fetch(self::BASE, 'store-1', true, self::T0 + 299);
        self::assertSame($first, $again);
        self::assertCount(1, $this->calls);
        self::assertSame([], $this->logger->warnings, 'a valid card logs nothing');
        self::assertContains(300, $this->cache->lifetimes);
        $r->fetch(self::BASE, 'store-1', true, self::T0 + 300);
        self::assertCount(2, $this->calls, 'expires at 300 s');
    }

    public function testFailureIsCachedFor60SecondsAndWarnsOncePerCachedFailure(): void
    {
        $this->api = ['code' => 500, 'body' => ''];
        $r = $this->relay();
        for ($i = 0; $i < 50; $i++) {
            self::assertFalse($r->fetch(self::BASE, 'store-1', true, self::T0 + $i)['ok']);
        }
        self::assertCount(1, $this->calls);
        self::assertCount(1, $this->logger->warnings);
        self::assertContains(60, $this->cache->lifetimes);
        $r->fetch(self::BASE, 'store-1', true, self::T0 + 60);
        self::assertCount(2, $this->calls, 'a failure expires at 60 s');
        self::assertCount(2, $this->logger->warnings);
    }

    public function testRecoversAfterTheFailureExpires(): void
    {
        $this->api = ['code' => 0, 'body' => ''];
        $r = $this->relay();
        self::assertFalse($r->fetch(self::BASE, 's', true, self::T0)['ok']);
        $this->api = ['code' => 200, 'body' => '{"a":1}'];
        self::assertFalse($r->fetch(self::BASE, 's', true, self::T0 + 59)['ok']);
        self::assertTrue($r->fetch(self::BASE, 's', true, self::T0 + 60)['ok']);
    }

    public function testEachStoreAndEachApiBaseHasItsOwnEntry(): void
    {
        $r = $this->relay();
        $r->fetch(self::BASE, 'store-1', true, self::T0);
        $r->fetch(self::BASE, 'store-2', true, self::T0);
        $r->fetch('https://staging.example-host.test', 'store-1', true, self::T0);
        self::assertCount(3, $this->calls);
        self::assertStringContainsString('store=store-2', $this->calls[1]);
    }

    public function testCallIsBuiltFromConfigurationOnly(): void
    {
        $this->relay()->fetch(self::BASE, 'a b&c', true, self::T0);
        self::assertSame([self::BASE . '/.well-known/agent-card.json?store=a%20b%26c'], $this->calls);
    }

    public function testRejectedHostIsNeverCalledAndIsCachedAsFailure(): void
    {
        $r = $this->relay();
        self::assertFalse($r->fetch(self::BASE, 's', false, self::T0)['ok']);
        self::assertFalse($r->fetch(self::BASE, 's', false, self::T0 + 1)['ok']);
        self::assertSame([], $this->calls);
        self::assertCount(1, $this->logger->warnings);
    }

    /** @return array<string, array{0: array{code:int, body:string}}> */
    public static function invalid(): array
    {
        return [
            'not 200' => [['code' => 404, 'body' => '{"a":1}']],
            'empty' => [['code' => 200, 'body' => '']],
            'too big' => [['code' => 200, 'body' => '{"a":"' . str_repeat('x', AgentCardRelay::MAX_BYTES) . '"}']],
            'not json' => [['code' => 200, 'body' => '<html>']],
            'json array' => [['code' => 200, 'body' => '[1]']],
            'json scalar' => [['code' => 200, 'body' => '1']],
        ];
    }

    /** @dataProvider invalid */
    public function testInvalidAnswersAreFailures(array $api): void
    {
        $this->api = $api;
        self::assertFalse($this->relay()->fetch(self::BASE, 's', true, self::T0)['ok']);
    }

    public function testSignatureHeadersAreFilteredAndSanitised(): void
    {
        $this->api = ['code' => 200, 'body' => '{}', 'headers' => [
            'X-JWS-Signature' => "a\r\nSet-Cookie: x", 'X-Manifest-Hash' => 'h', 'X-Evil' => 'z', 'X-JWS-Kid' => '',
        ]];
        $h = $this->relay()->fetch(self::BASE, 's', true, self::T0)['headers'];
        self::assertSame(['X-JWS-Signature' => 'aSet-Cookie: x', 'X-Manifest-Hash' => 'h'], $h);
    }

    public function testBusyLockWithEmptyCacheNeverCallsTheApiAndCachesNothing(): void
    {
        $r = $this->relay(true);
        self::assertFalse($r->fetch(self::BASE, 's', true, self::T0)['ok']);
        self::assertSame([], $this->calls);
        self::assertSame([], $this->cache->store);
        self::assertSame([], $this->logger->warnings);
    }

    public function testLockIsAlwaysReleased(): void
    {
        $r = $this->relay();
        $r->fetch(self::BASE, 's', true, self::T0);
        self::assertSame(1, $this->lock->locks);
        self::assertSame(1, $this->lock->unlocks);
        $this->api = ['code' => 500, 'body' => ''];
        $r->fetch(self::BASE, 'other', true, self::T0);
        self::assertSame($this->lock->locks, $this->lock->unlocks);
    }

    public function testLockIsReleasedWhenTheTransportThrows(): void
    {
        $this->cache = RelayDoubles::cache();
        $this->lock = RelayDoubles::lock();
        $r = RelayDoubles::relay($this->cache, $this->lock, RelayDoubles::logger(), static function (string $u): array {
            throw new \RuntimeException('boom');
        });
        try {
            $r->fetch(self::BASE, 's', true, self::T0);
            self::fail('expected exception');
        } catch (\RuntimeException) {
        }
        self::assertSame(1, $this->lock->unlocks);
    }

    public function testCacheHitDoesNotTakeTheLock(): void
    {
        $r = $this->relay();
        $r->fetch(self::BASE, 's', true, self::T0);
        $r->fetch(self::BASE, 's', true, self::T0 + 1);
        self::assertSame(1, $this->lock->locks);
    }

    private function seedCache(string $merchant, int $at): void
    {
        $this->cache->store['trusteed_agent_card_' . sha1(self::BASE . "\n" . $merchant)] = (string)json_encode(
            ['ok' => true, 'body' => '{"from":"other-process"}', 'headers' => [], 'at' => $at]
        );
    }

    public function testCacheIsReadAgainAfterTheLockIsTaken(): void
    {
        $this->cache = RelayDoubles::cache();
        $r = $this->relay(false, fn () => $this->seedCache('s', self::T0));
        $card = $r->fetch(self::BASE, 's', true, self::T0);
        self::assertSame('{"from":"other-process"}', $card['body']);
        self::assertSame([], $this->calls, 'the process that filled the cache already made the call');
    }

    public function testRequestThatCannotGetTheLockUsesWhatTheOtherProcessLeft(): void
    {
        $this->cache = RelayDoubles::cache();
        $r = $this->relay(true, fn () => $this->seedCache('s', self::T0));
        $card = $r->fetch(self::BASE, 's', true, self::T0);
        self::assertTrue($card['ok']);
        self::assertSame([], $this->calls);
    }

    public function testWaitForTheLockIsAtMostTwoSeconds(): void
    {
        $r = $this->relay();
        $r->fetch(self::BASE, 's', true, self::T0);
        self::assertSame([2], $this->lock->timeouts);
    }

    public function testLockNameChangesEveryMinuteSoAStuckLockCannotBlockLonger(): void
    {
        $this->api = ['code' => 500, 'body' => ''];
        $r = $this->relay();
        $r->fetch(self::BASE, 's', true, self::T0);
        $r->fetch(self::BASE, 's', true, self::T0 + 61);
        $r->fetch(self::BASE, 'other', true, self::T0 + 61);
        self::assertCount(3, $this->lock->names);
        [$a, $b, $c] = $this->lock->names;
        self::assertNotSame($a, $b, 'a new minute uses a new lock name');
        self::assertNotSame($b, $c, 'another store uses another lock');
        self::assertLessThanOrEqual(64, strlen($a), 'short enough for any lock provider');
    }

    public function testOnlyTheBusyLockFailureIsTransient(): void
    {
        $busy = $this->relay(true)->fetch(self::BASE, 's', true, self::T0);
        self::assertTrue($busy['transient']);
        $this->api = ['code' => 500, 'body' => ''];
        $this->cache = RelayDoubles::cache();
        $failed = $this->relay()->fetch(self::BASE, 's2', true, self::T0);
        self::assertFalse($failed['ok']);
        self::assertFalse($failed['transient']);
    }

    public function testFailureDoesNotReplaceAValidCardStoredMeanwhile(): void
    {
        $this->cache = RelayDoubles::cache();
        $r = RelayDoubles::relay($this->cache, RelayDoubles::lock(), $this->logger = RelayDoubles::logger(), function (string $u): array {
            $this->seedCache('s', self::T0);   // another request stores a valid card while this call runs
            return ['code' => 500, 'body' => ''];
        });
        $card = $r->fetch(self::BASE, 's', true, self::T0);
        self::assertTrue($card['ok']);
        self::assertSame('{"from":"other-process"}', $card['body']);
        self::assertSame([], $this->logger->warnings);
        $again = $r->fetch(self::BASE, 's', true, self::T0 + 1);
        self::assertSame('{"from":"other-process"}', $again['body'], 'the cache still holds the valid card');
    }
}
