<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Model\Setup;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Integration\Api\AuthorizationServiceInterface;
use Magento\Integration\Api\IntegrationServiceInterface;
use Magento\Integration\Api\OauthServiceInterface;
use Magento\Integration\Model\Integration;
use Magento\Integration\Model\Oauth\TokenFactory;

/**
 * Crea (o reutiliza) la integración «Trusteed» de Magento y devuelve su token de
 * acceso, que la API de Trusteed usa para leer el catálogo por REST.
 *
 * Hasta ahora el módulo no la creaba y el comerciante tenía que hacerlo a mano
 * en System → Integrations, aunque el canje exige `integration_token`. Solo se
 * concede lo que lee el conector (catálogo, stock, configuración de tienda y
 * pedidos solo en demo), no «All». La lista vive en IntegrationAcl.
 *
 * `oauth/consumer/enable_integration_as_bearer` va a 1: sin él el token de
 * integración no sirve como `Authorization: Bearer` y `/rest/V1/*` responde 401
 * «The consumer isn't authorized», que parece un fallo de permisos.
 * Es un ajuste GLOBAL de Magento (afecta a todas las integraciones de la tienda): hace falta porque el
 * conector manda `Authorization: Bearer <token de integración>`; evitarlo exigiría firmar cada petición
 * con OAuth 1.0a (cuatro credenciales y reescribir el cliente REST). Ver
 * wiki/protocol-notes/magento-acl-minimo-y-bearer-2026-12-07.md.
 */
class IntegrationTokenProvisioner
{
    public const INTEGRATION_NAME = 'Trusteed';
    private const CONFIG_BEARER = 'oauth/consumer/enable_integration_as_bearer';

    public function __construct(
        private readonly IntegrationServiceInterface $integrations,
        private readonly OauthServiceInterface $oauth,
        private readonly AuthorizationServiceInterface $authorization,
        private readonly TokenFactory $tokenFactory,
        private readonly WriterInterface $configWriter,
        private readonly ScopeConfigInterface $scopeConfig,
    ) {
    }

    public function accessToken(): string
    {
        $integration = $this->integrations->findByName(self::INTEGRATION_NAME);
        if (!$integration->getId()) {
            $integration = $this->integrations->create([
                'name' => self::INTEGRATION_NAME,
                'status' => Integration::STATUS_INACTIVE,
                'setup_type' => Integration::TYPE_MANUAL,
            ]);
        }

        $this->authorization->grantPermissions((int)$integration->getId(), IntegrationAcl::resources(
            $this->scopeConfig->isSetFlag(IntegrationAcl::CONFIG_DEMO_ORDER_PERMISSIONS)
        ));

        $token = $this->tokenFactory->create()->loadByConsumerIdAndUserType(
            (int)$integration->getConsumerId(),
            UserContextInterface::USER_TYPE_INTEGRATION
        );
        if (!$token->getId()) {
            $this->oauth->createAccessToken((int)$integration->getConsumerId(), true);
            $token = $this->tokenFactory->create()->loadByConsumerIdAndUserType(
                (int)$integration->getConsumerId(),
                UserContextInterface::USER_TYPE_INTEGRATION
            );
        }

        if ((int)$integration->getStatus() !== Integration::STATUS_ACTIVE) {
            $integration->setStatus(Integration::STATUS_ACTIVE)->save();
        }
        $this->configWriter->save(self::CONFIG_BEARER, '1');

        $value = (string)$token->getToken();
        if ($value === '') {
            throw new \RuntimeException('Could not obtain an access token for the Trusteed integration.');
        }

        return $value;
    }
}
