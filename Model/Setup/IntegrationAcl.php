<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Model\Setup;

/**
 * Recursos ACL de la integración «Trusteed», un solo sitio para el provisionador y el parche de datos.
 *
 * Tienda real: solo lo que USA el conector (catálogo, stock, configuración de tienda). Ojo: Magento no
 * separa lectura de escritura en catalog/catalog_inventory; «solo lee» describe el uso, no la capacidad.
 * Ningún
 * `Magento_Sales::*`: el conector no llama a /V1/orders ni a facturas.
 * Tienda de demostración: añade los recursos de pedido que usa el cliente de demo de Trusteed
 * (`actions_view` da GET /V1/orders: todos los pedidos con datos personales, inevitable; `invoice` y
 * `comment`: facturar y anotar el cobro). Se activa con la config
 * `trusteed_general/features/demo_order_permissions` = 1 (por defecto 0).
 */
final class IntegrationAcl
{
    public const CONFIG_DEMO_ORDER_PERMISSIONS = 'trusteed_general/features/demo_order_permissions';

    /** @var list<string> */
    private const STORE = [
        'Magento_Catalog::products',
        'Magento_Catalog::categories',
        'Magento_Catalog::catalog_inventory',
        'Magento_Catalog::attributes_attributes',
        'Magento_InventorySalesApi::stock',
        'Magento_Backend::store',
    ];

    /** @var list<string> */
    private const DEMO_ORDERS = [
        'Magento_Sales::actions_view',
        'Magento_Sales::invoice',
        'Magento_Sales::comment',
    ];

    /** @return list<string> */
    public static function resources(bool $demo): array
    {
        return $demo ? [...self::STORE, ...self::DEMO_ORDERS] : self::STORE;
    }
}
