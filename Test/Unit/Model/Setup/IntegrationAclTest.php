<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Model\Setup;

use PHPUnit\Framework\TestCase;
use Trusteed\AgenticCommerce\Model\Setup\IntegrationAcl;

final class IntegrationAclTest extends TestCase
{
    public function testProvisionerReadsItsListFromIntegrationAcl(): void
    {
        $src = (string)file_get_contents(__DIR__ . '/../../../../Model/Setup/IntegrationTokenProvisioner.php');
        self::assertStringContainsString('IntegrationAcl::resources(', $src);
        self::assertStringNotContainsString('Magento_', preg_replace('#/\*.*?\*/#s', '', $src) ?? $src);
    }

    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../../../../Model/Setup/IntegrationAcl.php';
    }

    public function testRealStoreGetsNoSalesResource(): void
    {
        foreach (IntegrationAcl::resources(false) as $resource) {
            self::assertStringStartsNotWith('Magento_Sales::', $resource);
        }
    }

    public function testRealStoreKeepsWhatTheConnectorReads(): void
    {
        $resources = IntegrationAcl::resources(false);
        foreach ([
            'Magento_Catalog::products',
            'Magento_Catalog::categories',
            'Magento_Catalog::attributes_attributes',
            'Magento_Catalog::catalog_inventory',
            'Magento_InventorySalesApi::stock',
            'Magento_Backend::store',
        ] as $needed) {
            self::assertContains($needed, $resources);
        }
    }

    public function testRealStoreHasNoWriteOpeningOrDeadResources(): void
    {
        $resources = IntegrationAcl::resources(false);
        foreach ([
            'Magento_Catalog::catalog',
            'Magento_CatalogInventory::cataloginventory',
            'Magento_Inventory::inventory',
            'Magento_Backend::stores',
        ] as $gone) {
            self::assertNotContains($gone, $resources);
        }
    }

    public function testDemoStoreAddsOnlyTheOrderResourcesTheDemoClientUses(): void
    {
        $real = IntegrationAcl::resources(false);
        $demo = IntegrationAcl::resources(true);
        $extra = array_values(array_diff($demo, $real));
        sort($extra);
        self::assertSame([
            'Magento_Sales::actions_view',
            'Magento_Sales::comment',
            'Magento_Sales::invoice',
        ], $extra);
        self::assertNotContains('Magento_Sales::all', $demo);
    }
}
