<?php

declare(strict_types=1);

namespace Magento\Integration\Api {
    if (!\interface_exists(IntegrationServiceInterface::class)) {
        interface IntegrationServiceInterface
        {
            public function findByName($name);
        }
    }
    if (!\interface_exists(AuthorizationServiceInterface::class)) {
        interface AuthorizationServiceInterface
        {
            public function grantPermissions($integrationId, $resources);
        }
    }
}

namespace Trusteed\AgenticCommerce\Test\Unit\Setup\Patch\Data {

    use PHPUnit\Framework\TestCase;
    use Psr\Log\NullLogger;
    use Trusteed\AgenticCommerce\Setup\Patch\Data\TrimIntegrationAcl;

    final class TrimIntegrationAclTest extends TestCase
    {
        public static function setUpBeforeClass(): void
        {
            require_once __DIR__ . '/../../../stubs/MagentoEavSetupStubs.php';
            require_once __DIR__ . '/../../../../../Model/Setup/IntegrationAcl.php';
            require_once __DIR__ . '/../../../../../Model/Setup/IntegrationTokenProvisioner.php';
            require_once __DIR__ . '/../../../../../Setup/Patch/Data/TrimIntegrationAcl.php';
        }

        /** @return array{0: TrimIntegrationAcl, 1: \stdClass} */
        private function patch(int $id, bool $demo): array
        {
            $log = new \stdClass();
            $log->granted = [];
            $integration = new class($id) {
                public function __construct(private int $id) {}
                public function getId() { return $this->id; }
            };
            $integrations = new class($integration) implements \Magento\Integration\Api\IntegrationServiceInterface {
                public function __construct(private object $i) {}
                public function findByName($name) { return $this->i; }
            };
            $auth = new class($log) implements \Magento\Integration\Api\AuthorizationServiceInterface {
                public function __construct(private \stdClass $log) {}
                public function grantPermissions($integrationId, $resources)
                {
                    $this->log->granted[] = [$integrationId, $resources];
                }
            };
            $config = new class($demo) implements \Magento\Framework\App\Config\ScopeConfigInterface {
                public function __construct(private bool $demo) {}
                public function getValue($path, $scope = 'default', $scopeCode = null) { return null; }
                public function isSetFlag($path, $scope = 'default', $scopeCode = null) { return $this->demo; }
            };
            return [new TrimIntegrationAcl($integrations, $auth, $config, new NullLogger()), $log];
        }

        public function testRealStoreIntegrationLosesSales(): void
        {
            [$patch, $log] = $this->patch(7, false);
            $patch->apply();
            self::assertCount(1, $log->granted);
            self::assertSame(7, $log->granted[0][0]);
            foreach ($log->granted[0][1] as $r) {
                self::assertStringStartsNotWith('Magento_Sales::', $r);
            }
        }

        public function testDemoKeepsOrderResources(): void
        {
            [$patch, $log] = $this->patch(7, true);
            $patch->apply();
            self::assertContains('Magento_Sales::invoice', $log->granted[0][1]);
        }

        public function testNoIntegrationDoesNothing(): void
        {
            [$patch, $log] = $this->patch(0, false);
            $patch->apply();
            self::assertSame([], $log->granted);
        }
    }
}
