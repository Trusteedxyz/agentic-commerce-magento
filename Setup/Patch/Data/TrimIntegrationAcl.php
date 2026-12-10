<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Setup\Patch\Data;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Integration\Api\AuthorizationServiceInterface;
use Magento\Integration\Api\IntegrationServiceInterface;
use Psr\Log\LoggerInterface;
use Trusteed\AgenticCommerce\Model\Setup\IntegrationAcl;
use Trusteed\AgenticCommerce\Model\Setup\IntegrationTokenProvisioner;

/**
 * Recorta la ACL de la integración «Trusteed» ya instalada (antes Magento_Sales::* de 1.3.8/1.3.9).
 * Solo cambian los permisos: el consumidor y el token no se tocan. Sin integración, no hace nada.
 * En una tienda de demo hay que poner `trusteed_general/features/demo_order_permissions=1` ANTES
 * de `setup:upgrade`, o la demo pierde los permisos de pedido.
 */
class TrimIntegrationAcl implements DataPatchInterface
{
    public function __construct(
        private readonly IntegrationServiceInterface $integrations,
        private readonly AuthorizationServiceInterface $authorization,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function apply(): self
    {
        try {
            $integration = $this->integrations->findByName(IntegrationTokenProvisioner::INTEGRATION_NAME);
            if (!$integration->getId()) {
                return $this;
            }
            // grantPermissions reemplaza el conjunto en una transacción: un fallo no deja la integración sin permisos.
            $this->authorization->grantPermissions(
                (int)$integration->getId(),
                IntegrationAcl::resources($this->scopeConfig->isSetFlag(IntegrationAcl::CONFIG_DEMO_ORDER_PERMISSIONS))
            );
        } catch (\Throwable $e) {
            // No tumba setup:upgrade, pero Magento marca el parche como aplicado y no se repite.
            $this->logger->error(
                'Trusteed TrimIntegrationAcl failed (' . $e->getMessage() . '). Permissions were NOT trimmed: '
                . 'save Stores > Trusteed setup again to apply the trim.'
            );
        }

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
