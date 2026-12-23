# Manual de Referencia — Trusteed Agentic Commerce para Magento 2

Versión 1.3.25 · Referencia Técnica para Desarrolladores e Integradores de Sistemas

---

## Tabla de Contenidos

1. [Arquitectura del Módulo](#1-arquitectura-del-módulo)
2. [Referencia de Configuración](#2-referencia-de-configuración)
3. [Esquema de Base de Datos](#3-esquema-de-base-de-datos)
4. [Eventos y Observadores](#4-eventos-y-observadores)
5. [Trabajos Cron](#5-trabajos-cron)
6. [Recursos ACL](#6-recursos-acl)
7. [Rutas de Administración](#7-rutas-de-administración)
8. [Rutas de Frontend](#8-rutas-de-frontend)
9. [Servicios](#9-servicios)
10. [Motor de Cumplimiento](#10-motor-de-cumplimiento)
11. [Bandeja de Salida de Webhooks](#11-bandeja-de-salida-de-webhooks)
12. [Verificación de Token de Agente](#12-verificación-de-token-de-agente)
13. [Manifiesto MCP](#13-manifiesto-mcp)
14. [Atributos de Extensión](#14-atributos-de-extensión)
15. [Endpoints de API Invocados](#15-endpoints-de-api-invocados)
16. [Modelo de Seguridad](#16-modelo-de-seguridad)
17. [Comandos de Consola](#17-comandos-de-consola)
18. [Parches de Datos](#18-parches-de-datos)
19. [Configuración Di.xml](#19-configuración-dixml)
20. [Registro de Eventos (Logging)](#20-registro-de-eventos-logging)

---

## 1. Arquitectura del Módulo

```
Trusteed_AgenticCommerce
├── Block/Adminhtml/          Bloques SPA para páginas de administración
├── Console/Command/          Comandos CLI (checkwebserver, webhook:status)
├── Controller/
│   ├── Adminhtml/            Controladores de administración
│   └── Wellknown/            Endpoint /.well-known/mcp.json del frontend
├── Cron/                     Vaciador de webhooks, latido de latencia, informe de capacidades, informe de páginas de política
├── Enforcement/              Lógica de la puerta HITL R043
├── Model/
│   ├── Config/               Lectores ScopeConfig + validador SSRF
│   ├── Manifest/             Constructor del manifiesto MCP
│   ├── Security/             Firmador HMAC + validador de URL de API
│   ├── Setup/                Proveedor de datos del asistente de configuración
│   ├── Storefront/           Detector de temas Hyvä/PWA
│   └── Webhook/              Repositorio de bandeja de salida + publicador de firma
├── Observer/                 Ganchos de eventos Magento (pedido, envío, pago)
├── Plugin/                   Plugin de atributo de extensión de pedido
├── Router/                   Enrutador de URL /.well-known
├── Service/                  EnforcementClient, AgentTokenVerifier, CartSignals
├── Setup/Patch/Data/         Parches de datos (atributo EAV, puente Hyvä, evento instalación)
├── Test/
│   ├── Integration/          Suite de pruebas de integración
│   ├── Static/               Verificador de consistencia de rutas
│   └── Unit/                 Suite de pruebas unitarias
├── etc/                      XML del módulo, DI, ACL, eventos, cron, config del sistema
├── i18n/                     Archivos de traducción
└── view/                     Layout y plantillas del administrador
```

**Nombre del módulo:** `Trusteed_AgenticCommerce`
**Paquete Composer:** `trusteed/agentic-commerce-magento`
**Espacio de nombres PHP:** `Trusteed\AgenticCommerce`
**Versión de configuración:** ninguna (usa Data Patches exclusivamente)

---

## 2. Referencia de Configuración

Todas las rutas están en **Tiendas → Configuración → Trusteed → Agentic Commerce**
(sección `trusteed_general` en `system.xml`).

### Grupo: Conexión API (`trusteed_general/general`)

| Campo                  | Ruta de Configuración                             | Tipo   | Ámbito    | Descripción                                                                                                                            |
| ---------------------- | ------------------------------------------------- | ------ | --------- | -------------------------------------------------------------------------------------------------------------------------------------- |
| API Base URL           | `trusteed_general/general/api_base_url`           | texto  | Global    | Raíz de la API de Trusteed (debe ser HTTPS). Predeterminado: `https://api.trusteed.xyz`                                                |
| Merchant ID            | `trusteed_general/general/merchant_id`            | texto  | Global    | Asignado por Trusteed al crear la cuenta                                                                                               |
| Integration Token      | `trusteed_general/general/integration_token`      | oculto | Global    | Token Bearer para llamadas API salientes. Almacenado cifrado                                                                           |
| Webhook Secret         | `trusteed_general/general/webhook_secret`         | oculto | Global    | Secreto HMAC-SHA256 para firmar entregas de webhook. Almacenado cifrado                                                                |
| Internal HMAC Secret   | `trusteed_general/general/internal_hmac_secret`   | oculto | Global    | Firma llamadas internas de latido (cabecera `X-Internal-Auth`). Debe coincidir con `INTERNAL_API_SECRET` en el entorno API de Trusteed |
| Webhook Secret Version | `trusteed_general/general/webhook_secret_version` | texto  | Global    | Incremente al rotar el secreto de webhook                                                                                              |
| Connection ID          | `trusteed_general/general/connection_id`          | texto  | Sitio web | Asignado por Trusteed al conectar. Identifica esta tienda en la entrega de webhooks                                                    |

### Grupo: Características (`trusteed_general/features`)

| Campo                           | Ruta de Configuración                                    | Tipo      | Ámbito    | Descripción                                                                                                                                              |
| ------------------------------- | -------------------------------------------------------- | --------- | --------- | -------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Enable WebMCP Bridge            | `trusteed_general/features/webmcp_enabled`               | selección | Sitio web | Inyecta el puente JS del storefront (búsqueda y carrito de invitado, independiente del de la tienda: el comprador debe añadir o revisar los artículos en la tienda antes de pagar; nunca hace el pedido, confirma el comprador en el checkout de la tienda). Se desactiva automáticamente en Hyvä/PWA Studio (solo ámbito por defecto; un `1` guardado a nivel de sitio web lo pisa)                                                                     |
| Enable Phase B                  | `trusteed_general/features/phase_b_enabled`              | selección | Global    | Reservado para futura SPA embebida. No activar                                                                                                           |
| Firma de agente de navegador    | `trusteed_general/features/browser_agent_signature_mode` | selección | Global    | Web Bot Auth (RFC 9421): `observe` verifica y registra; `enforce` además trata el pedido como realizado por ese agente verificado. Por defecto `observe` |
| Herramientas de checkout WebMCP | `trusteed_general/features/webmcp_checkout_tools`        | selección | Global    | Permite que un agente de navegador lea y rellene el checkout; nunca realiza el pedido. Por defecto `0`                                                   |

### Grupo: Páginas de política de la tienda (`trusteed_general/policy_pages`)

| Campo                  | Ruta de Configuración                        | Tipo      | Ámbito | Descripción                                                          |
| ---------------------- | -------------------------------------------- | --------- | ------ | -------------------------------------------------------------------- |
| Página de términos     | `trusteed_general/policy_pages/terms_page`   | selección | Global | Página CMS con sus términos; vacía = no se envía nada                |
| Página de privacidad   | `trusteed_general/policy_pages/privacy_page` | selección | Global | Página CMS con su política de privacidad; vacía = no se envía nada   |
| Página de devoluciones | `trusteed_general/policy_pages/returns_page` | selección | Global | Página CMS con su política de devoluciones; vacía = no se envía nada |

### Rutas de cumplimiento

| Ruta de Configuración                  | Descripción                                                   |
| -------------------------------------- | ------------------------------------------------------------- |
| `trusteed/enforcement/failure_mode`    | `observe` o `enforce`; ausente = `enforce`                    |
| `trusteed/enforcement/installation_id` | ID de instalación devuelto por la API de Trusteed al conectar |
| `trusteed/enforcement/hmac_secret`     | Secreto HMAC para firmar `POST /v1/rules/evaluate`            |

El Asistente de Configuración no escribe `failure_mode` y no tiene campo en el administrador: si falta, el módulo usa `enforce`. Para cambiarlo, ejecute `bin/magento config:set trusteed/enforcement/failure_mode observe` (o escriba esa ruta en `core_config_data`) y vacíe la caché de configuración.

---

## 3. Esquema de Base de Datos

### Tabla: `trusteed_webhook_outbox`

Bandeja de salida de entrega fiable para eventos de pedido. Las entradas son creadas
por observadores y vaciadas cada minuto por el cron `trusteed_webhook_drain`.

| Columna           | Tipo                        | Nulable | Descripción                                                                                                                                                                  |
| ----------------- | --------------------------- | ------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `id`              | int unsigned AUTO_INCREMENT | No      | Clave primaria                                                                                                                                                               |
| `event_id`        | varchar(36) UNIQUE          | No      | Identificador de evento UUID v4 (clave de idempotencia)                                                                                                                      |
| `event_type`      | varchar(32)                 | No      | `order_created`, `order_completed`, `order_refunded`, `order_cancelled`, `order_fulfilled` (los pagos fallidos no pasan por la bandeja: vea §15 `/api/v1/checkout-failures`) |
| `entity_id`       | int unsigned                | No      | `entity_id` del pedido Magento                                                                                                                                               |
| `increment_id`    | varchar(32)                 | No      | ID de incremento del pedido Magento (p. ej., `000000001`)                                                                                                                    |
| `composite_id`    | varchar(64)                 | No      | ID compuesto en formato `MAG:<increment_id>`                                                                                                                                 |
| `store_view_code` | varchar(32)                 | No      | Código de vista de tienda en el momento del evento                                                                                                                           |
| `payload`         | text                        | No      | Payload del pedido serializado (JSON)                                                                                                                                        |
| `status`          | varchar(16)                 | No      | `pending`, `delivered`, `dead`                                                                                                                                               |
| `retry_count`     | int unsigned                | No      | Número de intentos de entrega. Predeterminado: 0                                                                                                                             |
| `secret_version`  | int unsigned                | No      | Versión del secreto de webhook al encolar                                                                                                                                    |
| `next_attempt_at` | timestamp                   | Sí      | Hora mínima de entrega elegible (retroceso exponencial). NULL = elegible inmediatamente                                                                                      |
| `locked_until`    | timestamp                   | Sí      | Vencimiento del bloqueo de arrendamiento (mecanismo de bloqueo de trabajador)                                                                                                |
| `locked_by`       | varchar(64)                 | Sí      | Identificador del proceso que mantiene el arrendamiento                                                                                                                      |
| `created_at`      | timestamp                   | No      | Hora de creación de la entrada                                                                                                                                               |
| `updated_at`      | timestamp                   | No      | Hora de última modificación (actualización automática)                                                                                                                       |

**Índices:**

- `TRUSTEED_WEBHOOK_OUTBOX_EVENT_ID` (UNIQUE) en `event_id`
- `TRUSTEED_WEBHOOK_OUTBOX_STATUS_CREATED_AT` en `(status, created_at)`
- `TRUSTEED_WEBHOOK_OUTBOX_LOCKED_UNTIL` en `locked_until`
- `TRUSTEED_WEBHOOK_OUTBOX_STATUS_NEXT_ATTEMPT_AT_CREATED_AT` en `(status, next_attempt_at, created_at)` (Magento genera el nombre a partir de las columnas)

### Columnas añadidas a `sales_order`

| Columna                      | Tipo                  | Descripción                                                                               |
| ---------------------------- | --------------------- | ----------------------------------------------------------------------------------------- |
| `trusteed_receipt_uri`       | varchar(1024) nulable | URI del TrustReceipt. Inmutable una vez establecido                                       |
| `trusteed_receipt_status`    | varchar(16) nulable   | `signed` cuando hay una URI de recibo guardada; vacío en otro caso                        |
| `trusteed_browser_signature` | text nulable          | Traza de la comprobación Web Bot Auth (JSON: status, provider, keyId, source, verifiedAt) |

---

## 4. Eventos y Observadores

| Evento Magento                                                     | Clase Observador                  | Propósito                                                                                                                                                 |
| ------------------------------------------------------------------ | --------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `sales_order_save_after`                                           | `SalesOrderSaveAfter`             | Encola eventos `order_created`, `order_completed`, `order_refunded` y `order_cancelled` según el estado del pedido                                        |
| `sales_order_creditmemo_save_after`                                | `SalesCreditmemoSaveAfter`        | Encola `order_refunded` para reembolsos parciales                                                                                                         |
| `sales_model_service_quote_submit_before`                          | `CheckoutSubmitBefore`            | Cumplimiento pre-pedido: verifica el token del agente, llama a `/v1/rules/evaluate`, aplica congelación HITL (R043) o lanza `LocalizedException` en BLOCK |
| `sales_order_payment_failed`                                       | `SalesOrderPaymentFailedObserver` | Hace POST directo a `/api/v1/checkout-failures` (no pasa por la bandeja) para el seguimiento de fallos de pago R011                                       |
| `sales_order_shipment_save_after`                                  | `ShipmentSaveAfter`               | Encola `order_fulfilled` cuando se crea un envío                                                                                                          |
| `controller_action_predispatch` (frontend)                         | `BrowserSignaturePredispatch`     | Verifica las firmas Web Bot Auth de las peticiones de agentes de navegador y recuerda una verificada para el carrito                                      |
| `admin_system_config_changed_section_trusteed_general` (adminhtml) | `PolicyPagesConfigSaved`          | Envía las direcciones de las páginas de política al guardar la configuración                                                                              |

### Plugins

| Clase Plugin              | Objetivo                                     | Método                   | Tipo           | Propósito                                                                                                                 |
| ------------------------- | -------------------------------------------- | ------------------------ | -------------- | ------------------------------------------------------------------------------------------------------------------------- |
| `OrderRepositoryPlugin`   | `Magento\Sales\Api\OrderRepositoryInterface` | `save`, `get`, `getList` | after          | `save`: escribe la URI del recibo una sola vez y marca el estado `signed`; `get`/`getList`: cargan ambos atributos        |
| `OrderExtensionAttribute` | `Magento\Sales\Model\Order\Payment`          | `placeOrder`             | around + after | Garantiza que existe el contenedor de atributos de extensión y copia a los datos del pedido una URI de recibo ya presente |

---

## 5. Trabajos Cron

Los cuatro trabajos están en el grupo cron `default`. Los dos siguientes se ejecutan cada minuto; `trusteed_report_capabilities`, cada hora (minuto 17), y `trusteed_report_policy_pages`, cada día a las 03:41.

### `trusteed_webhook_drain`

**Clase:** `Trusteed\AgenticCommerce\Cron\DrainOutbox`

Procesa la tabla `trusteed_webhook_outbox`:

1. Selecciona entradas donde `status = 'pending'` Y (`next_attempt_at IS NULL` O `next_attempt_at <= NOW()`) Y (`locked_until IS NULL` O `locked_until < NOW()`)
2. Adquiere un arrendamiento (`locked_by = <worker-id>`, `locked_until = NOW() + 60s`)
3. Hace POST del payload a `POST /api/v1/webhook/magento/<connectionId>` con firma `X-Trusteed-Signature: t=<ts>,s=<hmac-sha256>`
4. En éxito (2xx): establece `status = 'delivered'`
5. En fallo: incrementa `retry_count` y establece un `next_attempt_at` exponencial — `2s × 2^retry_count`, con techo de 3600 s y ±20 % de jitter (véase §11)
6. Tras 8 reintentos (`OutboxRepository::MAX_RETRIES`): establece `status = 'dead'`

### `trusteed_lag_heartbeat`

**Clase:** `Trusteed\AgenticCommerce\Cron\EmitLagHeartbeat`

Cada minuto, calcula la antigüedad de la entrada `pending` más antigua de la bandeja
de salida y la informa a `POST /api/v1/internal/magento/lag-heartbeat` para que el panel
de Trusteed pueda alertar sobre latencias de entrega.

---

## 6. Recursos ACL

| ID de Recurso                      | Título                     | Notas                                                                                      |
| ---------------------------------- | -------------------------- | ------------------------------------------------------------------------------------------ |
| `Trusteed_AgenticCommerce::config` | Trusteed Agentic Commerce  | Concede acceso a todas las páginas de administración de Trusteed                           |
| `Trusteed_AgenticCommerce::token`  | Trusteed Embed Token Relay | Concede acceso al controlador de emisión de tokens usado por el Asistente de Configuración |

Para conceder a un rol personalizado acceso a las páginas de Trusteed, añada
`Trusteed_AgenticCommerce::config` en **Sistema → Permisos → Roles de Usuario → [Rol] → Recursos del Rol**.

---

## 7. Rutas de Administración

**Nombre frontal:** `trusteed` (definido en `etc/adminhtml/routes.xml`)

| Patrón URL                        | Controlador                                  | Descripción                                             |
| --------------------------------- | -------------------------------------------- | ------------------------------------------------------- |
| `/trusteed/dashboard/index`       | `Controller/Adminhtml/Dashboard/Index`       | Host SPA del panel                                      |
| `/trusteed/health/index`          | `Controller/Adminhtml/Health/Index`          | SPA de salud de la tienda                               |
| `/trusteed/ventas/index`          | `Controller/Adminhtml/Ventas/Index`          | SPA de ventas de agentes                                |
| `/trusteed/agentes/index`         | `Controller/Adminhtml/Agentes/Index`         | SPA de directorio de agentes                            |
| `/trusteed/reglas/index`          | `Controller/Adminhtml/Reglas/Index`          | SPA de reglas                                           |
| `/trusteed/pagos/index`           | `Controller/Adminhtml/Pagos/Index`           | SPA de métodos de pago                                  |
| `/trusteed/seguridad/index`       | `Controller/Adminhtml/Seguridad/Index`       | SPA de seguridad (fuera del menú)                       |
| `/trusteed/agentreadiness/index`  | `Controller/Adminhtml/Agentreadiness/Index`  | «¿Pueden comprar aquí los agentes IA?» (fuera del menú) |
| `/trusteed/protection/activate`   | `Controller/Adminhtml/Protection/Activate`   | «Activar mi protección» (POST)                          |
| `/trusteed/ajustes/index`         | `Controller/Adminhtml/Ajustes/Index`         | SPA de ajustes                                          |
| `/trusteed/setup/wizard`          | `Controller/Adminhtml/Setup/Wizard`          | Asistente de Configuración                              |
| `/trusteed/setup/save`            | `Controller/Adminhtml/Setup/Save`            | Acción de guardado del asistente                        |
| `/trusteed/setup/introspecttoken` | `Controller/Adminhtml/Setup/IntrospectToken` | Introspección de token AJAX                             |
| `/trusteed/token/issue`           | `Controller/Adminhtml/Token/Issue`           | Emite token embebido (POST)                             |
| `/trusteed/support/submit`        | `Controller/Adminhtml/Support/Submit`        | Envío de formulario de soporte                          |

---

## 8. Rutas de Frontend

**Nombres frontales:** `nlweb` y `trusteed` (los dos en `etc/frontend/routes.xml`)

| Patrón URL                     | Controlador                                               | Descripción                                        |
| ------------------------------ | --------------------------------------------------------- | -------------------------------------------------- |
| `/nlweb/products/index`        | `Controller/Products/Index`                               | Endpoint de búsqueda de productos NLWeb (proxiado) |
| `/nlweb/wellknown/mcpmanifest` | `Controller/Wellknown/McpManifest`                        | Devuelve el JSON del manifiesto MCP                |
| `/trusteed/webmcp/checkout`    | `Controller/Webmcp/Checkout`                              | Backend de las herramientas de checkout WebMCP     |
| `/.well-known/ucp`             | `Controller/Wellknown/UcpProfile` (vía `WellKnownRouter`) | Perfil UCP de la tienda, en caché 5 min            |
| `/.well-known/agent-card.json` | `Controller/Wellknown/AgentCard` (vía `WellKnownRouter`)  | Agent card de la tienda, en caché 5 min            |

`/.well-known/mcp.json` es la URL canónica del manifiesto y la que usan los agentes. **No**
se llega a ella a través del `frontName` `nlweb`: la resuelve `Router/WellKnownRouter.php`,
un router propio registrado con `sortOrder=10` en `etc/frontend/di.xml`, que despacha
directamente la acción `Controller/Wellknown/McpManifest`. La ruta
`/nlweb/wellknown/mcpmanifest` de la tabla anterior es ese mismo controlador alcanzado por
el `frontName` normal, y existe sólo como alternativa para servidores web a los que no se
les puede hacer reescribir la ruta con punto `/.well-known/`.

---

## 9. Servicios

### `EnforcementClient`

**Clase:** `Trusteed\AgenticCommerce\Service\EnforcementClient`

Cliente HTTP para la API de evaluación de reglas de Trusteed.

| Método                                                         | Devuelve                                   | Descripción                                                                                                         |
| -------------------------------------------------------------- | ------------------------------------------ | ------------------------------------------------------------------------------------------------------------------- |
| `evaluate(array $payload): string`                             | `ALLOW` \| `BLOCK` \| `ESCALATE`           | Llama a `POST /v1/rules/evaluate`. En error de transporte, devuelve `BLOCK` (modo enforce) o `ALLOW` (modo observe) |
| `getDidResolver(string $merchantId): array`                    | `array<{did, publicKeyJwk}>`               | Obtiene el mapa DID de agente → clave pública del snapshot. Array vacío en fallo                                    |
| `getRules(string $merchantId): array`                          | `array<{ruleCode, params, mode, enabled}>` | Obtiene la configuración de reglas del snapshot                                                                     |
| `consumeNonce(string $agentDid, string $jti, int $exp): array` | `{outcome, reason, httpStatus}`            | Registra un nonce de un solo uso para protección contra replay                                                      |

**Formato de firma** (estilo Stripe):

```
X-Trusteed-Signature: t=<unix-timestamp>,s=<hmac-sha256-hex>
```

donde el HMAC se calcula sobre `"<timestamp>.<rawBody>"`.

### `AgentTokenVerifier`

**Clase:** `Trusteed\AgenticCommerce\Service\AgentTokenVerifier`

Verifica tokens JWT de agente firmados con Ed25519:

1. Analiza la cabecera/payload del JWT (decodificación base64url directa sin librería)
2. Busca la clave pública del agente en el snapshot (`getDidResolver`)
3. Verifica la firma Ed25519 usando `sodium_crypto_sign_verify_detached` (se requiere `ext-sodium`; `paragonie/sodium_compat` no es una dependencia declarada)
4. Valida las claims `exp`, `iat`, `iss`, `aud`
5. Llama a `consumeNonce` para protección contra replay

### `CartSignals`

**Clase:** `Trusteed\AgenticCommerce\Service\CartSignals`

Extrae señales de nivel de carrito de un presupuesto Magento para incluirlas en el
payload de `/v1/rules/evaluate`:

- Total del carrito
- Número de artículos
- IDs de categoría de producto
- Metadatos del agente de los atributos personalizados del presupuesto

### `AgentHistoryFetcher`

**Clase:** `Trusteed\AgenticCommerce\Service\AgentHistoryFetcher`

Obtiene el historial de pedidos del agente desde la API de Trusteed para rellenar
el campo de contexto `agentHistory` en `/v1/rules/evaluate`.

---

## 10. Motor de Cumplimiento

### Flujo

```
sales_model_service_quote_submit_before
    ↓
CheckoutSubmitBefore::execute()
    ↓
¿Es un pedido de agente? (el presupuesto tiene amcp_agent_token)
    ↓ SÍ
AgentTokenVerifier::verify()
    ↓ VALID / INVALID / UNVERIFIED
EnforcementClient::evaluate({
    merchantId, agentId, orderContext,
    platform: "magento",
    installationId, timestamp
})
    ↓
ALLOW    → continuar (el pedido se crea normalmente)
BLOCK    → lanzar LocalizedException (el pedido NO se crea)
ESCALATE → congelar presupuesto (is_active=0), sellar flags HITL, lanzar LocalizedException
```

### ESCALATE (R043 HITL)

Cuando `evaluate()` devuelve `ESCALATE`:

1. `R043HitlGate::buildFreezePayload()` extrae el código de regla, motivo e ID de evaluación
2. El presupuesto se marca con metadatos personalizados:
   - `amcp_hitl_pending = 1`
   - `amcp_hitl_rule_code = <ruleCode>`
   - `amcp_hitl_reason = <reason>`
   - `amcp_hitl_evaluation_id = <evaluationId>`
3. El presupuesto `is_active` se establece en `0` (evita la recaptura del cliente)
4. Se lanza una `LocalizedException` — Magento no crea el pedido
5. El intento aparece en el panel de Trusteed para revisión del comerciante

### Modo de fallo

| Valor de configuración | Comportamiento en error de transporte                                      |
| ---------------------- | -------------------------------------------------------------------------- |
| `enforce`              | Devuelve `BLOCK` — el pedido del agente es rechazado                       |
| `observe`              | Devuelve `ALLOW` — el pedido del agente procede, la infracción se registra |

---

## 11. Bandeja de Salida de Webhooks

### Formato del payload de entrega

```json
{
  "eventId": "<uuid-v4>",
  "eventType": "order.created",
  "merchantId": "<merchant-id>",
  "connectionId": "<connection-id>",
  "compositeOrderId": "MAG:000000001",
  "storeViewCode": "default",
  "secretVersion": 1,
  "order": {
    "incrementId": "000000001",
    "entityId": 1,
    "status": "pending",
    "grandTotal": "99.99",
    "currency": "USD",
    "items": [...]
  },
  "timestamp": "2026-06-18T10:00:00Z"
}
```

### Cabeceras de firma

```
X-Trusteed-Signature: t=<unix>,s=<hmac-sha256>
X-Trusteed-Secret-Version: 1
```

Entrada HMAC: `"<timestamp>.<rawBody>"`

### Programación de reintentos

Retroceso exponencial, calculado por `Cron/DrainOutbox.php::backoffDelaySeconds()`:

```
espera = min(2 × 2^retry_count, 3600) ± 20 % de jitter
```

La base son **2 segundos** (`BACKOFF_BASE_SECONDS`), el techo **3600 segundos**
(`BACKOFF_MAX_SECONDS`), y se aplica un jitter simétrico de ±20 %
(`BACKOFF_JITTER_RATIO = 0.20`) para que los reintentos de varios procesos no se agolpen
a la vez. La espera nunca baja de la base de 2 segundos. El cron no duerme: sella
`next_attempt_at` y termina.

| Intento (`retry_count`) | Espera nominal hasta el siguiente intento |
| ----------------------- | ----------------------------------------- |
| 0                       | 2 s                                       |
| 1                       | 4 s                                       |
| 2                       | 8 s                                       |
| 3                       | 16 s                                      |
| ...                     | se duplica cada vez                       |
| 11 y siguientes         | 3600 s (techo)                            |

Tras **8 intentos** (`OutboxRepository::MAX_RETRIES = 8`) la fila se marca como `dead`.
Las entradas `dead` no se reintentan. Cada pasada del vaciador procesa como máximo 50
filas (`BATCH_SIZE`) y se detiene a los 55 segundos (`MAX_RUNTIME_SECONDS`).

---

## 12. Verificación de Token de Agente

Los tokens de agente son JWTs firmados con Ed25519 (algoritmo `EdDSA`, curva `Ed25519`).

### Claims del token

`iss`, `aud`, `exp`, `iat`, `nonce` y `jti` son todos **obligatorios**. Un token al que le
falte cualquiera de ellos se rechaza como `invalid` (véase `Service/AgentTokenVerifier.php`).

| Claim        | Tipo           | Cómo se valida                                                                                          |
| ------------ | -------------- | ------------------------------------------------------------------------------------------------------- |
| `iss`        | string         | DID del agente. Debe coincidir con el DID derivado del `kid` de la cabecera — guarda anti key-confusion |
| `aud`        | string         | Debe ser el literal `trusteed`. (**No** es el Merchant ID)                                              |
| `merchantId` | string         | Opcional. Si viene, debe coincidir con el Merchant ID configurado en la tienda                          |
| `exp`        | timestamp Unix | Vencimiento. Se rechaza en cuanto `ahora > exp + 30` (30 segundos de tolerancia de reloj)               |
| `iat`        | timestamp Unix | Momento de emisión. Se rechaza en cuanto `ahora - iat > 300` (`MAX_AGE_SECONDS`)                        |
| `nonce`      | string         | Obligatorio, de 16 a 64 caracteres                                                                      |
| `jti`        | string         | Identificador de un solo uso, debe cumplir `/^[A-Za-z0-9_-]{16,128}$/`; si falta → `missing_jti`        |

El verificador no lee `sub` ni `platform`. La antigüedad máxima del token es por tanto de
**300 segundos** desde `iat` (el mismo número en todos los verificadores de plataforma).

### Resultados de la verificación

| Resultado    | Significado                                        |
| ------------ | -------------------------------------------------- |
| `VERIFIED`   | Firma válida, claims válidas, nonce no reproducido |
| `INVALID`    | Firma inválida, token vencido o nonce ya usado     |
| `UNVERIFIED` | Sin token o token no analizable                    |

### Resolución de clave pública

Las claves públicas de los agentes se obtienen del snapshot de cumplimiento
(`GET /v1/rules/snapshot/<merchantId>`) como conjunto JWK. El snapshot se almacena
en caché en memoria durante la duración de la solicitud para evitar llamadas API repetidas.

---

## 13. Manifiesto MCP

**Endpoint:** `GET /.well-known/mcp.json`
**Controlador:** `Trusteed\AgenticCommerce\Controller\Wellknown\McpManifest`
**Constructor:** `Trusteed\AgenticCommerce\Model\Manifest\Builder`

El manifiesto indica a los agentes IA qué capacidades expone su tienda.
Está firmado con una clave Ed25519 provisionada por Trusteed.

### Campos del manifiesto

```json
{
  "schema_version": "1.0",
  "issuer": "https://api.trusteed.xyz",
  "merchant_id": "<merchant-id>",
  "store_views": [
    { "code": "default", "base_url": "https://su-tienda.com" },
    { "code": "fr", "base_url": "https://su-tienda.fr" }
  ],
  "capabilities": ["checkout", "catalog_search", "order_status"],
  "updated_at": "<iso8601>",
  "signature": {
    "jws": "<jws-compacto-desacoplado>",
    "kid": "<id-de-clave>",
    "alg": "EdDSA",
    "signed_at": "<iso8601>"
  }
}
```

Notas sobre la forma real:

- `capabilities` es un **array plano de tres cadenas** — `checkout`, `catalog_search` y
  `order_status` — no un objeto de banderas de características, y no incluye ninguna lista
  de métodos de pago.
- `signature` es un **objeto** (`jws` / `kid` / `alg` / `signed_at`), no una cadena JWS suelta.
- `issuer` es la URL base configurada de la API de Trusteed. No existen los campos
  `store_url`, `connection_id`, `platform`, `mcp_endpoint` ni `issued_at`.
- `store_views[]` enumera cada vista de tienda publicada con su URL base, para que los
  agentes puedan hacer coincidencia por prefijo más largo entre varios dominios.
- El `signed_payload` que devuelve el backend se sirve **literalmente**: el backend es la
  autoridad sobre `issuer`, `merchant_id` y `capabilities` (ADR-014), y servir sus bytes
  exactos es lo que hace que el JWS desacoplado verifique contra lo que recibió el agente.
- `schema_version` es la clave que busca `bin/magento trusteed:check-webserver` para decidir
  si el endpoint está sirviendo un manifiesto de verdad.

---

## 14. Atributos de Extensión

El módulo añade atributos de extensión a `Magento\Sales\Api\Data\OrderInterface`:

| Atributo                  | Tipo   | Descripción                                                        |
| ------------------------- | ------ | ------------------------------------------------------------------ |
| `trusteed_receipt_uri`    | string | URI del TrustReceipt                                               |
| `trusteed_receipt_status` | string | `signed` cuando hay una URI de recibo guardada; vacío en otro caso |

Definidos en `etc/extension_attributes.xml`. Cargados/guardados mediante
`Plugin/Sales/OrderExtensionAttribute.php` y `Plugin/Repository/OrderRepositoryPlugin.php`.

El módulo no obtiene la URI por sí mismo: solo la guarda cuando un pedido se guarda por el repositorio con el atributo de extensión rellenado.

---

## 15. Endpoints de API Invocados

El módulo realiza llamadas HTTPS salientes a la API de Trusteed. Todas las llamadas
requieren HTTPS y son validadas por `ApiBaseUrlValidator` (guardia SSRF).

| Método | Ruta                                                      | Cuándo                                                                                                                       | Autenticación                                            | Timeout |
| ------ | --------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------- | ------- |
| `POST` | `/v1/rules/evaluate`                                      | En cada intento de pago                                                                                                      | `X-Trusteed-Signature` (HMAC)                            | 5 s     |
| `GET`  | `/v1/rules/snapshot/<merchantId>`                         | Por fallo de caché de solicitud                                                                                              | `X-Trusteed-Signature` (HMAC)                            | 5 s     |
| `POST` | `/v1/agent-events/nonce-consume`                          | Tras la verificación del token                                                                                               | `X-Trusteed-Signature` (HMAC)                            | 5 s     |
| `GET`  | `/.well-known/jwks.json`                                  | Verificación de la firma del snapshot                                                                                        | ninguna (claves públicas)                                | 5 s     |
| `GET`  | `/.well-known/agent-card.json?store=<merchantId>`         | Agent card, solo con la caché del servidor vacía (válida 300 s, fallo 60 s)                                                  | ninguna                                                  | 5 s     |
| `POST` | `/api/v1/webhook/magento/<connectionId>`                  | Entrega de la bandeja de salida                                                                                              | `X-Trusteed-Signature` (HMAC)                            | 10 s    |
| `POST` | `/api/v1/internal/magento/lag-heartbeat`                  | Cada minuto (cron de monitor de latencia)                                                                                    | `X-Internal-Auth` (HMAC)                                 | 10 s    |
| `POST` | `/api/v1/internal/magento/event`                          | Parche de datos del evento de instalación                                                                                    | `X-Internal-Auth` (HMAC)                                 | 10 s    |
| `POST` | `/api/v1/internal/magento/manifest/sign`                  | Construcción del manifiesto (firma remota, ADR-050)                                                                          | `X-Internal-Auth` (HMAC)                                 | 5 s     |
| `POST` | `/api/v1/enforcement/capabilities`                        | Una vez por versión del juego de capacidades                                                                                 | `X-Internal-Auth` (HMAC)                                 | 3 s     |
| `POST` | `/api/v1/auth/introspect`                                 | Introspección de token del asistente                                                                                         | token bearer bajo prueba                                 | 5 s     |
| `POST` | `/platform/magento/validate-connect-token`                | Conexión del Asistente de Configuración                                                                                      | token de conexión                                        | 5 s     |
| `GET`  | `/api/v1/trust/overview?merchantId=<id>`                  | Render de la pestaña de salud                                                                                                | `X-Trusteed-Signature` (HMAC)                            | 6 s     |
| `POST` | `/api/v1/coupon-attempts-failed`                          | Observador de cupón inválido (el observador existe pero no está registrado en events.xml: esta llamada no se hace en 1.3.25) | `X-Trusteed-Signature` (HMAC)                            | 1,5 s   |
| `POST` | `/api/v1/checkout-failures`                               | Observador de pago fallido                                                                                                   | `X-Trusteed-Signature` (HMAC)                            | 1,5 s   |
| `GET`  | `/api/v1/checkout-failures/count`                         | Señales de historial del agente                                                                                              | `X-Trusteed-Signature` (HMAC)                            | 3 s     |
| `GET`  | `/api/v1/agents/<agentIdHash>/cross-merchant-abuse-check` | Señales de historial del agente                                                                                              | `X-Trusteed-Signature` (HMAC)                            | 3 s     |
| `GET`  | `/api/v1/merchants/<merchantId>/disputes/count`           | Señales de historial del agente                                                                                              | `X-Trusteed-Signature` (HMAC)                            | 3 s     |
| `GET`  | `/api/v1/health`                                          | Sonda de alcance de `ApiBaseUrlValidator`                                                                                    | ninguna                                                  | 5 s     |
| `POST` | `/v1/embed/magento/issue-token`                           | Emisión de token del SPA de administración                                                                                   | `X-Embed-Magento-Secret` (secreto de embed por conexión) | 10 s    |
| `POST` | `/v1/embed/support/report`                                | «Enviar diagnóstico» del administrador                                                                                       | `Authorization: Bearer` (token de integración)           | 10 s    |

**La agent card y su bloqueo.** Mientras una petición rellena la caché de la agent card mantiene un bloqueo (espera como máximo 2 segundos); la petición que no lo consigue y no encuentra nada en caché responde `404` con `Cache-Control: no-store` y no llama a la API. El nombre del bloqueo cambia cada minuto, de modo que un bloqueo que deje un proceso muerto de forma abrupta (con `lock/provider=cache` Magento puede conservarlo hasta 7200 segundos) solo puede retener a la tienda durante el minuto al que pertenece. Por eso, en el cambio de minuto dos peticiones pueden llamar a la API a la vez; si una falla, no sustituye una ficha válida que haya guardado la otra.

**Los timeouts no son uniformes** — cambian según quién llama, tal como se lista arriba:
`EnforcementClient` y `ApiBaseUrlValidator` usan 5 s, `Manifest\Builder` 5 s
(`SIGN_TIMEOUT_SECONDS`), `Webhook\SignaturePublisher` 10 s (`TIMEOUT_SECONDS`, y sirve
además el latido y la llamada del evento de instalación), `Adminhtml\Token\Issue` y
`Adminhtml\Support\Submit` 10 s, `Block\Adminhtml\Health\Tab` 6 s (`SCORE_HTTP_TIMEOUT`),
`AgentHistoryFetcher` 3 s (`HTTP_TIMEOUT_SECONDS`) y `CapabilitiesReporter` 3 s. Los dos
observadores de «disparar y olvidar» son los más ajustados: 1500 ms en total y 800 ms para
conectar (`CURLOPT_TIMEOUT_MS` / `CURLOPT_CONNECTTIMEOUT_MS`), de modo que un backend lento
no pueda retrasar un pago. `ApiBaseUrlValidator` además limita el tiempo de conexión a 5 s
(`CONNECT_TIMEOUT_SECONDS`).

La verificación TLS entre pares siempre está habilitada (`CURLOPT_SSL_VERIFYPEER=true`,
`CURLOPT_SSL_VERIFYHOST=2`) y las redirecciones HTTP están deshabilitadas
(`CURLOPT_FOLLOWLOCATION=false`). `Manifest\Builder` aplica además una lista cerrada de
hosts permitidos antes de enviar el secreto HMAC interno a ningún sitio.

---

## 16. Modelo de Seguridad

### Protección SSRF

`Model/Security/ApiBaseUrlValidator.php` valida la `api_base_url` configurable por
el administrador contra una lista de hosts de API de Trusteed conocidos y permitidos.
Cualquier intento de cambiar la URL de API a un host no permitido es rechazado
antes de enviar cualquier payload firmado.

### Fortalecimiento TLS

Todas las llamadas curl salientes aplican:

- Solo esquema HTTPS (`CURLPROTO_HTTPS`)
- Verificación TLS de par y host
- Sin seguimiento de redirecciones

### Firma HMAC

Todas las llamadas API salientes y entregas de webhook están firmadas con
HMAC-SHA256 en formato estilo Stripe: `t=<timestamp>,s=<hex>`. La entrada de
firma es `"<timestamp>.<rawBody>"`.

### Versionado del secreto de webhook

El campo de configuración `webhook_secret_version` se incluye en cada cabecera de
entrega. Rote los secretos así:

1. Actualice el secreto en el panel de Trusteed
2. Pegue el nuevo secreto en la configuración de Magento
3. Incremente `Webhook Secret Version`

Trusteed acepta la versión anterior durante una ventana de gracia de 5 minutos durante la rotación.

### Protección contra replay

Los tokens de agente incluyen un claim `jti` (JWT ID). El módulo llama a
`POST /v1/agent-events/nonce-consume` tras verificar cada token. Una respuesta 409
indica replay — el token se trata como `INVALID`.

---

## 17. Comandos de Consola

| Comando                    | Clase                                | Descripción                                                                                                                                                                                                                                             |
| -------------------------- | ------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `trusteed:check-webserver` | `Console/Command/CheckWebserver.php` | Pide `/.well-known/mcp.json` por la URL base insegura de la tienda y confirma que la respuesta es un manifiesto de verdad (comprueba que haya un `schema_version` de primer nivel). Si falla, imprime los fragmentos de reescritura para Nginx y Apache |
| `trusteed:webhook:status`  | `Console/Command/WebhookStatus.php`  | Imprime estadísticas de la bandeja de salida: recuentos de pendientes, entregados y muertos, y antigüedad de la entrada pendiente más antigua                                                                                                           |

Ambos nombres están registrados en `etc/di.xml` bajo
`Magento\Framework\Console\CommandListInterface`.

Uso:

```bash
bin/magento trusteed:check-webserver
bin/magento trusteed:webhook:status
```

---

## 18. Parches de Datos

| Clase de Parche              | Propósito                                                                                                                                                                                                                                                                       | Idempotente |
| ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------- |
| `AddAgenticVisibleAttribute` | Añade el atributo EAV de producto `is_agentic_visible` (booleano, por defecto 1). Solo filtrado de catálogo de spec-050 FR-A-013 — `Controller/Products/Index.php` sirve a los agentes únicamente los productos marcados con `1`. **No** es una regla: ninguna regla CEL lo lee | Sí          |
| `DisableBridgeOnHyva`        | Detecta temas Hyvä o PWA Studio y establece `trusteed_general/features/webmcp_enabled = 0` en el ámbito por defecto, al instalar o al guardar el asistente, para evitar conflictos JS del storefront; un `1` guardado a nivel de sitio web lo pisa                                                                                                                                             | Sí          |
| `EmitInstallEvent`           | Llama a `POST /api/v1/internal/magento/event` para registrar la marca temporal de instalación y la versión de Magento en el panel de Trusteed                                                                                                                                   | Sí          |
| `ReportSignalCapabilities`   | Informa de qué señales de carrito puede proyectar esta instalación, vía `POST /api/v1/enforcement/capabilities`. Sin él, una regla cuya señal nunca llega devuelve `NO_SIGNAL` en cada pago — pasa en silencio mientras se muestra como ENFORCE                                 | Sí          |

---

## 19. Configuración Di.xml

Entradas clave de inyección de dependencias:

```xml
<!-- EnforcementClient recibe el validador SSRF vía DI -->
<type name="Trusteed\AgenticCommerce\Service\EnforcementClient">
    <arguments>
        <argument name="urlValidator" xsi:type="object">
            Trusteed\AgenticCommerce\Model\Security\ApiBaseUrlValidator
        </argument>
    </arguments>
</type>

<!-- Comandos de consola -->
<type name="Magento\Framework\Console\CommandListInterface">
    <arguments>
        <argument name="commands" xsi:type="array">
            <item name="trusteed_check_webserver" xsi:type="object">
                Trusteed\AgenticCommerce\Console\Command\CheckWebserver
            </item>
            <item name="trusteed_webhook_status" xsi:type="object">
                Trusteed\AgenticCommerce\Console\Command\WebhookStatus
            </item>
        </argument>
    </arguments>
</type>
```

`Model\Webhook\OutboxRepository` se inyecta como **clase concreta**. No existe ninguna
`OutboxRepositoryInterface` ni ninguna `<preference>` para ella — dependa de la clase.

Consulte `etc/di.xml` y `etc/frontend/di.xml` para la configuración completa.

---

## 20. Registro de Eventos (Logging)

Todas las entradas de registro del módulo llevan el prefijo `[trusteed]` y se
escriben en `var/log/system.log` (registrador predeterminado de Magento) en los
siguientes niveles:

| Nivel     | Mensajes de ejemplo                                                                               |
| --------- | ------------------------------------------------------------------------------------------------- |
| `debug`   | Acierto de caché del snapshot, nonce consumido ACCEPTED                                           |
| `info`    | Encole exitoso en bandeja de salida, webhook entregado                                            |
| `warning` | Timeout de API, rechazo del guardia SSRF, desajuste de verificación HMAC, HTTP no-2xx en evaluate |
| `error`   | Configuración obligatoria faltante, fallo de vaciado de bandeja de salida tras máximos reintentos |

Para habilitar el registro de debug:

```bash
bin/magento config:set dev/debug/debug_logging 1
```

### Atajos de grep para registros

```bash
# Todas las entradas de Trusteed
grep '\[trusteed\]' var/log/system.log

# Solo problemas de entrega de bandeja de salida
grep '\[trusteed\] webhook\|deliver\|dead\|retry' var/log/system.log

# Decisiones de cumplimiento
grep '\[trusteed\] evaluate\|BLOCK\|ALLOW\|ESCALATE' var/log/system.log

# Problemas de tokens de agente
grep '\[trusteed\] token\|nonce\|verify\|INVALID\|REPLAY' var/log/system.log
```
