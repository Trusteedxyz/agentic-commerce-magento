<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Support;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Lock\LockManagerInterface;
use Psr\Log\AbstractLogger;
use Trusteed\AgenticCommerce\Model\Discovery\AgentCardRelay;

/** Test doubles for AgentCardRelay: in-memory cache, lock, logger and a relay whose transport is a callable. */
final class RelayDoubles
{
    public static function cache(): CacheInterface
    {
        return new class implements CacheInterface {
            /** @var array<string,string> */
            public array $store = [];
            /** @var array<string,mixed> */
            public array $lifetimes = [];

            public function load($identifier)
            {
                return $this->store[$identifier] ?? false;
            }

            public function save($data, $identifier, $tags = [], $lifeTime = null)
            {
                $this->store[$identifier] = $data;
                $this->lifetimes[$identifier] = $lifeTime;
                return true;
            }

            public function remove($identifier)
            {
                unset($this->store[$identifier]);
                return true;
            }

            public function clean($tags = [])
            {
                $this->store = [];
                return true;
            }
        };
    }

    /**
     * $busy = true: lock() never succeeds (another request holds it). $onLock runs when lock() is called, to
     * simulate another process filling the cache meanwhile.
     */
    public static function lock(bool $busy = false, ?callable $onLock = null): LockManagerInterface
    {
        return new class ($busy, $onLock) implements LockManagerInterface {
            public int $locks = 0;
            public int $unlocks = 0;
            /** @var list<string> */
            public array $names = [];
            /** @var list<int> */
            public array $timeouts = [];

            public function __construct(private bool $busy, private $onLock)
            {
            }

            public function isLocked(string $name): bool
            {
                return $this->busy;
            }

            public function lock(string $name, int $timeout = -1): bool
            {
                $this->locks++;
                $this->names[] = $name;
                $this->timeouts[] = $timeout;
                if ($this->onLock !== null) {
                    ($this->onLock)();
                }
                return !$this->busy;
            }

            public function unlock(string $name): bool
            {
                $this->unlocks++;
                return true;
            }
        };
    }

    public static function logger(): object
    {
        return new class extends AbstractLogger {
            /** @var list<string> */
            public array $warnings = [];

            public function log($level, $message, array $context = []): void
            {
                if ($level === 'warning') {
                    $this->warnings[] = (string)$message;
                }
            }
        };
    }

    /** @param callable(string):array{code:int, body:string, headers?:array<string,string>} $http */
    public static function relay(CacheInterface $cache, $lock, $logger, callable $http): AgentCardRelay
    {
        return new class ($cache, $lock, $logger, $http) extends AgentCardRelay {
            /** @var callable */
            private $fake;

            public function __construct($c, $l, $log, callable $fake)
            {
                parent::__construct($c, $l, $log);
                $this->fake = $fake;
            }

            protected function httpGet(string $url): array
            {
                return ($this->fake)($url);
            }
        };
    }
}
