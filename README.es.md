[English](README.md) | **Español** | [Français](README.fr.md) | [Deutsch](README.de.md)

# Trusteed Agentic Commerce para Magento 2

Los agentes de IA son un tipo nuevo de comprador online. Con Trusteed, la red que conecta a negocios y agentes, pueden comprar en tu tienda con las condiciones que tú fijes.

- Define tus reglas de negocio: a quién dejas comprar, hasta qué importe, qué categorías no quieres ofrecer a los agentes, límites de precio, niveles de stock que te protejan de agentes fraudulentos, y más.
- Recibe recibos firmados. Cada compra que un agente hace por MCP a través de Trusteed genera un recibo firmado criptográficamente y verificable, en el que cualquier cambio posterior en su contenido se detecta. Registra lo que hizo el agente; por sí solo no es una firma ni un sello de tiempo electrónicos cualificados, así que no sirve como evidencia de disputa lista para un banco o un tribunal.
- Consulta lo que hacen los agentes: cuánto gastan, qué productos compran y con qué frecuencia.
- Bloquea a los agentes que parezcan peligrosos o den problemas.
- Acepta pagos de agentes en divisas digitales. La red Trusteed los liquida sobre el protocolo x402. Este módulo no procesa esos pagos por su cuenta, así que tu checkout de Magento sigue como está hoy. Los rails de pago se configuran en el lado de Trusteed y se muestran en el panel de administración.
- Deja que los agentes compren en tu tienda a través de la red Trusteed, que aporta la identidad, las reglas y, en las compras que los agentes hacen por MCP, el recibo. El cobro sigue pasando por los métodos de pago que ya tienes en Magento.

## Vídeo guía

[![Vídeo guía: instalación y configuración de Trusteed para Magento 2](https://img.youtube.com/vi/nKYV0Pr96N8/maxresdefault.jpg)](https://youtu.be/nKYV0Pr96N8)

**[Ver el screencast](https://youtu.be/nKYV0Pr96N8)**: instalación y configuración del módulo 1.3.16, unos 8 minutos.

## Capturas de pantalla

| Panel de control | Ventas de agentes | Reglas de negocio |
|-----------|------------|----------------|
| ![Dashboard](docs/screenshots/screenshot-02-dashboard.png) | ![Sales](docs/screenshots/screenshot-04-ventas.png) | ![Rules](docs/screenshots/screenshot-05-rules.png) |

| Agentes | Reglas y opciones | Recibos de confianza |
|--------|----------------|----------------|
| ![Agents](docs/screenshots/screenshot-06-agentes.png) | ![Rules Detail](docs/screenshots/screenshot-07-rules-detail.png) | ![Trust Receipts](docs/screenshots/screenshot-08-trust-receipts.png) |

| Asistente de configuración | Configuración del asistente |
|-------------|-------------|
| ![Setup](docs/screenshots/screenshot-01-setup-wizard.png) | ![Config](docs/screenshots/screenshot-03-setup-wizard-config.png) |

| Ventas IA: Listado de recibos automatizados |
|------------------------------------------------|
| ![Listado de recibos](docs/screenshots/screenshot-09-receipts-list.png) |

Cada pedido que un agente hace por MCP a través de Trusteed genera un recibo de confianza firmado, listado en **Trusteed → Mis ventas → Recibos de venta** con su estado de verificación y su URI. Desde el listado puedes abrir el detalle de un recibo para ver sus campos y copiar el JWS en bruto. Verificar por tu cuenta un JWS cualquiera todavía no tiene un endpoint público dedicado. Las demás vías de compra (ACP REST, WebMCP, pago en navegador) se miden por separado. La cobertura medida se publica en /status y /api/v1/health (`trust_receipt_coverage`).

## Características

- Endpoint MCP en `/.well-known/mcp.json`: descubierto automáticamente por las plataformas de agentes de IA.
- Cola de salida de webhooks (outbox): entrega fiable de pedidos, envíos y reembolsos al backend de Trusteed, con reintento y backoff automáticos.
- Verificación del token del agente: valida la identidad del agente en cada solicitud de checkout.
- Puerta de aprobación (HITL): cuando salta la regla R043 del backend, el pedido queda retenido a la espera de aprobación humana en vez de enviarse.
- Recibos de confianza: cada compra que un agente hace por MCP a través de Trusteed genera un recibo firmado con Ed25519; las demás vías de compra se miden por separado.
- Panel de administración: una SPA que muestra sesiones de agentes, ventas, reglas y estado de salud.
- Registro de auditoría: cada interacción de un agente queda registrada con su identidad y el veredicto.

## Documentación

- [Guía de instalación](docs/INSTALLATION_GUIDE_ES.md) ([EN](docs/INSTALLATION_GUIDE.md)): requisitos, instalación, conexión, verificación y resolución de problemas
- [Guía de usuario](docs/USER_GUIDE_ES.md) ([EN](docs/USER_GUIDE.md)): uso diario del panel de administración y de las reglas de negocio
- [Manual de referencia](docs/REFERENCE_MANUAL_ES.md) ([EN](docs/REFERENCE_MANUAL.md)): endpoints, rutas de configuración, comandos de consola y modelo de datos

## Compatibilidad

| Versión de Magento | PHP | Estado |
|-----------------|-----|--------|
| Open Source 2.4.7 | 8.2, 8.3 | ✅ Compatible |
| Open Source 2.4.8 | 8.2, 8.3 | ✅ Compatible |
| Adobe Commerce 2.4.7 | 8.2, 8.3 | ✅ Compatible |
| Adobe Commerce 2.4.8 | 8.2, 8.3 | ✅ Compatible |

## Requisitos

- Magento Open Source o Adobe Commerce 2.4.7+
- PHP 8.2 u 8.3
- Una cuenta de Trusteed ([regístrate gratis en trusteed.xyz](https://trusteed.xyz))

## Instalación

### Vía Composer (desde GitHub, aún no publicado en Packagist)

Este paquete **todavía no está publicado en Packagist**, así que Composer no puede
resolverlo solo por su nombre. Añade primero el repositorio al `composer.json` de tu
proyecto Magento:

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/Trusteedxyz/agentic-commerce-magento" }
  ]
}
```

Después instálalo:

```bash
composer require trusteed/agentic-commerce-magento:^1.2
bin/magento module:enable Trusteed_AgenticCommerce
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

### Carga manual

1. **Descarga el `.zip` instalable** desde la
   [**⬇ última GitHub Release**](https://github.com/Trusteedxyz/agentic-commerce-magento/releases/latest)
   El fichero adjunto se llama `trusteed-agentic-commerce-magento-<versión>.zip`.
   Todas las versiones publicadas están en la [página de Releases](https://github.com/Trusteedxyz/agentic-commerce-magento/releases).
2. Descomprime en `app/code/Trusteed/AgenticCommerce/`
3. Ejecuta los comandos `bin/magento` anteriores desde la raíz de tu Magento

## Configuración

1. Inicia sesión en tu **Panel de Administración** de Magento
2. Ve a **Trusteed → Configuración** (el asistente de configuración)
3. Haz clic en **Conectar con Trusteed →** y autoriza tu tienda en la ventana emergente que se abre
4. Selecciona las vistas de tienda que quieres exponer a los agentes de IA
5. Haz clic en **Guardar**

### Ajustes avanzados

Navega a **Stores → Configuration → Trusteed → Agentic Commerce**:

**API Connection** (`trusteed_general/general`):

| Ajuste | Descripción |
|---------|-------------|
| API Base URL | Endpoint del backend de Trusteed, p. ej. `https://api.trusteed.xyz` |
| Merchant ID | Tu identificador de comercio |
| Integration Token | Cifrado. Autentica esta tienda contra la API de Trusteed |
| Webhook Secret | Cifrado. Verifica las firmas de los webhooks entrantes |
| Internal HMAC Secret | Cifrado. Firma las llamadas internas de heartbeat y administración (cabeceras `X-Trusteed-Connection-Id`, `X-Trusteed-Timestamp` y `X-Trusteed-Signature`, HMAC-SHA256); lo provisiona el equipo de operaciones de Trusteed |
| Webhook Secret Version | Increméntalo al rotar el secreto de webhooks |
| Connection ID | Lo emite Trusteed al conectar la tienda; identifica esta tienda en la entrega de webhooks |

**Features** (`trusteed_general/features`):

| Ajuste | Descripción |
|---------|-------------|
| Enable WebMCP Bridge | Inyecta el bridge JavaScript del storefront. Se desactiva solo en temas Hyvä y PWA Studio |
| Enable Phase B (Embedded SPA) | Reservado para una versión futura. Déjalo apagado salvo que te lo indique el soporte de Trusteed |

El comportamiento del enforcement (incluida la puerta de aprobación humana R043) no se configura aquí:
lo determinan las reglas que defines en **Trusteed → Mis Reglas** y el snapshot firmado de reglas que
sirve el backend. Los tokens de agente se aceptan con una antigüedad máxima de 330 segundos (más una
tolerancia de 30 segundos sobre `exp`); esta ventana es fija en el conector, no es un ajuste.

## Páginas de administración

Tras la instalación aparece un menú **Trusteed** en la barra lateral del admin de Magento:

| Página | Ruta | Descripción |
|------|------|-------------|
| Inicio | `trusteed/dashboard` | Vista general de las sesiones y la actividad de los agentes |
| ¿Cómo va mi tienda? | `trusteed/health` | Salud de la conexión y puntuación de confianza |
| Mis ventas | `trusteed/ventas` | Pedidos originados por agentes y sus recibos de confianza |
| A quién le vendo | `trusteed/agentes` | Identidades de agente que ha visto tu tienda |
| Mis Reglas | `trusteed/reglas` | Reglas de negocio que se aplican en el checkout |
| Métodos de pago | `trusteed/pagos` | Rails de pago que reporta Trusteed |
| Seguridad | `trusteed/seguridad` | Registro de auditoría y alertas de anomalías |
| Ajustes | `trusteed/ajustes` | Configuración del módulo |
| Configuración | `trusteed/setup/wizard` | Asistente de configuración (conectar o reconectar la tienda) |

## Desinstalación

```bash
bin/magento module:disable Trusteed_AgenticCommerce
bin/magento setup:upgrade
composer remove trusteed/agentic-commerce-magento
```

Para eliminar las tablas de base de datos:

```bash
bin/magento setup:db-declaration:generate-whitelist --module-name=Trusteed_AgenticCommerce
# Then manually drop: trusteed_webhook_outbox
# And columns on sales_order: trusteed_receipt_uri, trusteed_receipt_status
```

## El panel de preparación agéntica

**¿Me encuentran los agentes?** es una página dentro de tu panel de
administración que responde a una sola pregunta: cuando un agente de compra con
IA visita tu tienda, ¿se encuentra lo que tú crees que se encuentra?

Nunca enseña una nota única. Tres columnas, sin promediar, porque responden a
preguntas distintas y pueden contradecirse con toda legitimidad:

| Columna | Qué es |
| --- | --- |
| **Lo que dice un tercero** | El veredicto de un escáner externo, citado tal cual y nunca convertido a una escala nuestra |
| **¿Coincide lo que dices con lo que haces?** | 16 comprobaciones que contrastan lo que tu tienda **anuncia** con lo que **responde de verdad**. Esta es la parte que ningún escáner externo puede hacer: necesita tus credenciales |
| **Lo que hemos visto pasar** | Tráfico agéntico real en la ventana elegida: qué agentes llegaron, qué herramientas usaron, hasta dónde llegaron y dónde fallaron |

Una comprobación que no se ha podido hacer se informa como **sin comprobar**,
con el motivo. Nunca se descarta en silencio ni se cuenta como aprobado.

### Qué mira cada comprobación

| Comprobación | Qué detecta |
| --- | --- |
| C1 | Anuncias herramientas que tu tienda no sirve |
| C2 | Anuncias un protocolo de compra cuyo endpoint no responde |
| C3 | El precio del catálogo no es el que se cobra |
| C4 | Se anuncia disponible lo que no lo está |
| C5 | Tu política de devoluciones dice cosas distintas según dónde se mire |
| C6 | Anuncias como disponible algo que está apagado |
| C7 | Reglas activadas que no pueden actuar por falta de datos |
| C8 | Tus reglas observan pero no bloquean |
| C9 | La forma de identificarse que anuncias no funciona |
| C10 | Un agente puede comprar cualquier importe sin tu confirmación |
| C11 | El punto de venta usa reglas caducadas |
| C12 | Operaciones sin comprobante firmado |
| C13 | Direcciones anunciadas que no funcionan |
| C14 | Los agentes ven datos desfasados de tu tienda |
| C15 | Credenciales de identidad a punto de caducar |
| C16 | El plazo de entrega que prometes no es el que cumples |

Algunas comprobaciones necesitan algo más que tu configuración para ejecutarse, y
la página lo dice en vez de dejar un hueco:

- C3, C4, C5 y C14 necesitan tu tienda conectada. Comparan contra tu catálogo
  real, y sin credenciales no hay con qué comparar.
- C16 necesita pedidos entregados. Compara lo que prometes con lo que has
  cumplido de verdad, y eso no se puede sin historial.
- Esta vez no había nada que comparar: por ejemplo, C12 no tiene nada que
  mirar hasta que un agente haya completado una compra, y eso no es un suspenso.

Las comprobaciones se ejecutan una vez al día y la página enseña el resultado
**con su fecha**, para que nadie tome por actual el veredicto de ayer.

## Registro de cambios

### 1.3.21

- Seguridad: la integración «Trusteed» ya no recibe ningún permiso `Magento_Sales::*` en una tienda real (el conector solo lee catálogo, stock y ajustes de la tienda). `bin/magento setup:upgrade` recorta una integración existente; su token no se toca.
- Añadido: cuando un agente de navegador firma su navegación con Web Bot Auth pero no la petición final que hace el pedido, la firma verificada se recuerda 30 minutos en la sesión del servidor de tu tienda, ligada al mismo carrito. Cada pedido guarda un breve rastro de la comprobación de la firma en una columna nueva `trusteed_browser_signature`; ejecuta `bin/magento setup:upgrade` tras actualizar.
- Seguridad: solo se recuerda una firma verificada y nada de lo que envía el navegador puede crearla.
- Añadido: nueva pestaña «Agencias con acceso» en Ajustes del panel: ves qué agencias pueden consultar los datos de tu tienda, cuándo accedió cada una por última vez y su registro de accesos. Puedes confirmar un acceso pendiente o retirarlo cuando quieras.
- Añadido: «Ventas por agente»: las ventas que hicieron agentes en los últimos 30 días, por agente y por canal. Aparece cuando Trusteed tiene los datos.
- Añadido: un selector del peldaño de confianza de tus reglas para agentes y la opción de bloquear o permitir un agente concreto.
- Cambiado: los importes de las reglas se muestran en la moneda de la tienda y no en céntimos, y el aviso de campo obligatorio sale solo si el campo falta.
- Cambiado: cuando una cifra no se puede medir, el panel dice «no medido» en lugar de mostrar un 0.
- Cambiado: textos más claros de las acciones de agentes en los recibos y en las pantallas de peldaños y de agentes.

### 1.3.20

- Nuevo: en Tiendas > Ajustes > Configuración > Trusteed > Agentic Commerce > Store policy pages puedes elegir las páginas donde tu tienda publica sus condiciones, su política de privacidad y la información de devoluciones y desistimiento. El módulo comunica sus direcciones a Trusteed; de cada una que dejes vacía, no se envía nada.

El historial completo de todas las versiones está en [CHANGELOG.md](CHANGELOG.md) (en inglés).

## Soporte

- Correo de soporte: support@trusteed.xyz
- Issues de GitHub: [github.com/Trusteedxyz/agentic-commerce-magento/issues](https://github.com/Trusteedxyz/agentic-commerce-magento/issues)

## Licencia

Open Software License 3.0 (OSL-3.0). Consulta [LICENSE](LICENSE) para el texto completo.
