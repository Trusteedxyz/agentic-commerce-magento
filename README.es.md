[English](README.md) | **Español** | [Français](README.fr.md) | [Deutsch](README.de.md)

# Trusteed Agentic Commerce para Magento 2

Comprueba primero tu tienda: <https://trusteed.xyz/es/audit> · Agencias e integradores: <https://trusteed.xyz/es/partners>

Los agentes de compra con IA ya pueden encontrar productos y hacer pedidos en nombre de las personas. Este módulo te deja decidir qué puede hacer un agente en tu tienda y te da una prueba firmada de lo que hizo.

- **Tú pones los límites.** Importes máximos, países, categorías y productos que los agentes no pueden comprar, horarios, qué agentes permites o bloqueas y compras que esperan tu aprobación.
- **Tú guardas la prueba.** Cuando un agente completa una compra por el checkout MCP de Trusteed en una tienda con la protección activada, Trusteed emite un recibo firmado. Si el contenido se cambia después, la comprobación de la firma falla.
- **Tú ves lo que hacen los agentes.** Qué agentes llegaron, qué decidieron tus reglas y qué compraron.

Trusteed nunca toca tu dinero ni los números de tarjeta. El módulo no procesa pagos: el checkout y los métodos de pago de tu Magento siguen como están. Trusteed no verifica la identidad ni la edad de los compradores ni de las personas que hay detrás de los agentes.

**Estado:** la integración con Magento forma parte del programa de comercios fundadores de Trusteed, con incorporación guiada gratuita («Con acompañamiento»). La ponemos en marcha contigo.

## Qué incluye el módulo

### Control

| Función | Dónde | Notas |
|---------|-------|-------|
| **Reglas de negocio en el checkout.** Antes de que Magento cree el pedido, el módulo pide a Trusteed que compruebe tus reglas; un pedido que una regla bloquea no se crea. | Trusteed → My rules | Tú eliges qué reglas están activas |
| **Aprobación antes del pago.** Una regla puede pausar la compra de un agente hasta que la apruebes o la rechaces. | Trusteed → My sales → To approve | Se aplica cuando enciendes la regla |
| **Hasta dónde llega un agente.** Elige un peldaño: *Quote without charging*, *Purchase with approval* o *Delegated purchase*. Puedes volver atrás cuando quieras y tus límites se conservan. | Trusteed → My rules | El panel marca cada peldaño como Disponible, Con acompañamiento o Previsto |
| **Permitir o bloquear agentes concretos**, y activar o desactivar las compras de invitado. | Trusteed → My rules / Agents | |
| **Qué pueden ver los agentes.** Productos y categorías tienen el ajuste *Visible to Agents*. | Catálogo → producto o categoría | Visible por defecto |
| **Qué herramientas sirve tu tienda a los agentes.** | Trusteed → Settings | Conjunto básico hasta que guardas una lista |

Una caída de Trusteed no bloquea a tus compradores humanos. Si nuestro servicio no responde, las reglas de toda la tienda que se aplican a todos (importe máximo, países, horario y similares) se siguen ejecutando dentro de Magento, sobre la última instantánea de reglas verificada. Las compras de agente se detienen por defecto en ese caso.

### Prueba

| Función | Dónde |
|---------|-------|
| **Activate my protection.** Crea la clave con la que Trusteed firma los recibos de tu tienda. Nada la activa por ti. | Trusteed → Home |
| **Recibos firmados** de las compras que los agentes completan por el checkout MCP de Trusteed: con su estado, legibles campo a campo y descargables en ZIP. | Trusteed → My sales → AI Sales |
| **Comprueba tú mismo un recibo.** Los verificadores de código abierto de Trusteed comprueban un recibo sin conexión: `@trusteed/verifier` (npm) y `trusteed-verifier` (PyPI). | Fuera de Magento |
| **Registro de auditoría** de la actividad de agentes y de los cambios de seguridad. | Trusteed → My sales → Audit |

Un recibo es un registro firmado de lo ocurrido y de lo que decidieron tus reglas. Por sí solo no prueba el pago ni quién tiene razón en una disputa, y no es una firma ni un sello de tiempo electrónicos cualificados. Otras vías de compra (ACP REST, WebMCP, pago en el navegador) se miden por separado.

### Visibilidad

- **Trust:** la puntuación de confianza de tu tienda y el siguiente paso para mejorarla.
- **Can AI agents buy here?** (pestaña dentro de Trust): lo que dice un escáner externo, si lo que tu tienda anuncia coincide con lo que responde de verdad y qué agentes la han visitado. Tres columnas separadas, nunca una nota media; una comprobación que no pudo ejecutarse lo dice y da el motivo.
- **Sales by agent** (nombre en el panel): pedidos de agentes confirmados en los últimos 30 días, por agente y por canal.
- **Agencies with access** (Settings): qué agencia puede ver los datos de tu tienda, cuándo lo hizo por última vez y un botón para confirmar o retirar ese acceso.
- **Payment methods:** los métodos de pago que Trusteed comunica para tu tienda. Los pagos en moneda digital por x402 están en pruebas (sin dinero real).

### Descubrimiento

Una vez conectada, tu tienda publica en su propio dominio:

- `/.well-known/mcp.json`: un manifiesto firmado con la identidad y las capacidades de tu tienda. Todavía no lista endpoints, y es un documento de descubrimiento, no el endpoint MCP en sí.
- `/.well-known/ucp`: el perfil UCP de tu tienda, generado por Trusteed. El módulo lo reenvía desde tu dominio (HTTP 200, en caché 5 minutos); solo si Trusteed no responde o responde con error y no hay copia reciente redirige (302) a Trusteed.
- `/.well-known/agent-card.json`: la agent card de tu tienda, generada por Trusteed. El módulo comprueba que es un objeto JSON y la sirve sin cambios, y guarda una copia en la caché de Magento durante 5 minutos (un fallo, 1 minuto). Si Trusteed no responde, devuelve un error o no conoce la tienda, contesta un 404 JSON (`agent_card_unavailable`). Mientras la tienda no esté conectada, el módulo no lo atiende y se muestra la página 404 normal de Magento.
- `/llms.txt`: un texto breve, servido por el módulo, que enlaza los tres documentos anteriores y la skill de compra de Trusteed, y menciona WebMCP solo si lo has activado. Mientras la tienda no esté conectada, el módulo no lo atiende. Un `pub/llms.txt` físico tiene prioridad sobre el del módulo.
- `/nlweb/products`: tu catálogo visible para agentes como datos estructurados.

### Opcional, para agentes de navegador

En **Tiendas → Configuración → Trusteed → Agentic Commerce → Features**:

| Ajuste | Qué hace | Por defecto |
|--------|----------|-------------|
| Browser agent signature (Web Bot Auth) | Verifica la firma de los agentes de navegador (RFC 9421). *Observe* verifica y registra; *Enforce* además trata el pedido como hecho por ese agente verificado. | Observe |
| WebMCP checkout tools | Permite a un agente de navegador leer y rellenar el checkout. Nunca hace el pedido: confirma el comprador. | Desactivado |
| Enable WebMCP Bridge | Añade el script puente en la tienda: un agente de navegador puede buscar en el catálogo y gestionar un carrito de invitado. Ese carrito es independiente del de la tienda: el comprador debe añadir o revisar los artículos en la tienda antes de pagar. Nunca hace el pedido: confirma el comprador en el checkout de la tienda. La API REST pública propia de Magento (`/V1/guest-carts/…`) existe con o sin este módulo y no la cambia. Se desactiva solo en temas Hyvä y PWA Studio: el parche solo escribe el valor del ámbito por defecto, al instalar o al guardar el asistente, y un `1` guardado a nivel de sitio web lo pisa. Límites: los productos con opciones (configurables) no se pueden añadir (Magento responde 400); `search` necesita GraphQL activo; las tools solo se registran si el navegador expone `toolManager` o `navigator.modelContext`; no es el puente común 0.3.x (sin herramientas de red ni skill de guía de compra); con la tienda conectada, el `/llms.txt` del módulo tapa una página CMS o reescritura de URL con esa ruta. | Desactivado |

## Vídeo guía

[![Vídeo guía: instalar y configurar Trusteed para Magento 2](https://img.youtube.com/vi/nKYV0Pr96N8/maxresdefault.jpg)](https://youtu.be/nKYV0Pr96N8)

**[Ver el screencast](https://youtu.be/nKYV0Pr96N8)**: instalación y configuración del módulo 1.3.16, unos 8 minutos. Algunos nombres de menú han cambiado desde entonces; sigue los pasos de abajo.

## Documentación

Las guías de abajo se escribieron para la 1.2; algunos nombres de menú difieren.

- [Guía de instalación](docs/INSTALLATION_GUIDE_ES.md) ([EN](docs/INSTALLATION_GUIDE.md)): requisitos, instalación, conexión, verificación y resolución de problemas.
- [Guía de usuario](docs/USER_GUIDE_ES.md) ([EN](docs/USER_GUIDE.md)): uso diario del panel de administración y de las reglas de negocio.
- [Manual de referencia](docs/REFERENCE_MANUAL_ES.md) ([EN](docs/REFERENCE_MANUAL.md)): endpoints, rutas de configuración, comandos CLI, modelo de datos.
- [CHANGELOG.md](CHANGELOG.md): qué cambió en cada versión (en inglés).

## Requisitos

- Magento Open Source o Adobe Commerce 2.4.7 o posterior (según declara el módulo)
- PHP 8.2 o posterior (la guía de instalación recoge PHP 8.2 y 8.3 con Magento 2.4.7 y 2.4.8)
- Extensiones PHP `curl`, `json`, `openssl` y `sodium`
- El cron de Magento en marcha: los pedidos se entregan a Trusteed desde una cola cada minuto
- Una cuenta de Trusteed, que se crea al conectar la tienda

## Instalación

### Vía Composer (desde GitHub)

Añade el repositorio al `composer.json` de tu proyecto Magento para que Composer instale el paquete directamente desde GitHub:

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/Trusteedxyz/agentic-commerce-magento" }
  ]
}
```

Después instálalo:

```bash
composer require trusteed/agentic-commerce-magento:^1.3
bin/magento module:enable Trusteed_AgenticCommerce
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

### Carga manual

1. **Descarga el `.zip` instalable** desde la [**⬇ última release de GitHub**](https://github.com/Trusteedxyz/agentic-commerce-magento/releases/latest). El archivo adjunto se llama `trusteed-agentic-commerce-magento-<versión>.zip`. Todas las versiones publicadas están en la [página de Releases](https://github.com/Trusteedxyz/agentic-commerce-magento/releases).
2. Extrae en `app/code/Trusteed/AgenticCommerce/`
3. Ejecuta los comandos `bin/magento` de arriba desde la raíz de tu Magento

## Actualización

```bash
composer update trusteed/agentic-commerce-magento
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

**Antes de desplegar, desde la raíz de Magento, borra los ficheros publicados del módulo**: `find pub/static var/view_preprocessed -type d -name Trusteed_AgenticCommerce -prune -exec rm -rf {} +`. Magento no sobrescribe un fichero ya publicado, ni con `-f`.

Tras actualizar, ejecuta `bin/magento setup:upgrade && bin/magento setup:di:compile` y después `bin/magento cache:flush`. En modo producción ejecuta también `bin/magento setup:static-content:deploy -f` antes de `cache:flush`; sin él, el script puente antiguo (0.2.0, que podía hacer pedidos sin confirmación del comprador) sigue en `pub/static`. En modo developer, borra antes `generated/code/Trusteed/AgenticCommerce` (el interceptor generado del router cambió).

Si habías activado «Enable WebMCP Bridge» en una versión anterior (cuando no hacía nada), el puente empieza a funcionar tras esta actualización: revisa el ajuste.

**Si vienes de la 1.3.20 o anterior, `bin/magento setup:upgrade` es obligatorio.** Añade una columna a la tabla de pedidos y recorta los permisos de la integración «Trusteed» (solo catálogo, stock y ajustes de tienda; su token no se toca).

## Conecta tu tienda

1. En el admin de Magento, abre **Trusteed → Connect your store**.
2. Haz clic en **Connect with Trusteed →** y autoriza tu tienda en la ventana emergente.
3. Selecciona las vistas de tienda que quieres exponer a los agentes de IA y haz clic en **Save Configuration**.
4. Ve a **Trusteed → Home** y haz clic en **Activate my protection**. Sin este paso no hay clave para firmar tus recibos.
5. Opcional: en **Tiendas → Configuración → Trusteed → Agentic Commerce → Store policy pages**, elige tus páginas de condiciones, privacidad y devoluciones. Trusteed solo recibe la dirección de cada página que elijas.
6. Abre **Trusteed → My rules** y enciende las reglas que quieras.

Si la conexión no terminó, el admin muestra un aviso: tus reglas no se aplican hasta que termine.

### Ajustes avanzados

**Tiendas → Configuración → Trusteed → Agentic Commerce → API Connection** contiene los datos de conexión que el módulo rellena al conectar: URL base de la API, ID de comercio, token de integración y secreto de webhook (ambos cifrados), versión del secreto de webhook e ID de conexión. También hay una «Legacy internal key» opcional: no hace falta, porque el módulo firma sus llamadas internas con una clave derivada de tu conexión; se conserva solo como respaldo para tiendas que ya la tenían. Deja «Enable Phase B» desactivado: está reservado.

El módulo acepta un token de agente como máximo 300 segundos desde su emisión; un margen de 30 segundos absorbe las diferencias de reloj en las horas de caducidad y de emisión. Cada token solo puede usarse una vez. Esta ventana es fija en el conector; no es un ajuste.

## Páginas de administración

Tras la instalación aparece un menú **Trusteed** en la barra lateral del admin de Magento:

| Página | Descripción |
|--------|-------------|
| Home | Resumen de la actividad de agentes y botón **Activate my protection** |
| My sales | Pedidos, recibos firmados (AI Sales), claves, registro de auditoría y compras pendientes de aprobación |
| Agents | Agentes vistos por tu tienda y compras de invitado |
| My rules | Reglas de negocio aplicadas en el checkout y hasta dónde llega un agente |
| Payment methods | Métodos de pago comunicados por Trusteed |
| Trust | Puntuación de confianza, siguiente paso y pestaña **Can AI agents buy here?** |
| Settings | Herramientas que sirve tu tienda, agencias con acceso, checkout y WebMCP |
| Connect your store | Conectar o reconectar la tienda |

## Qué envía el módulo a Trusteed

- En cada checkout, antes de que Magento cree el pedido (compradores y agentes): importe total del carrito y moneda, líneas (ID de producto, SKU, cantidad, precio unitario), categorías, códigos de cupón, país de facturación y de envío, código del método de pago y nivel de stock, para que tus reglas puedan decidir. Ni nombre, ni correo, ni dirección postal.
- Cambios de estado de los pedidos (número de pedido, importe total, estado y fase; en pedidos de agente, el agente y el canal). El correo del cliente no se envía.
- Envíos y reembolsos.
- Pagos fallidos y cupones rechazados, para las reglas de abuso. No se envían números de tarjeta.
- Las direcciones de las páginas de políticas que elijas, si eliges alguna.
- Un latido que informa del retraso de la cola de pedidos y, cada hora, un informe de qué señales de carrito aporta tu instalación.
- Mediante la integración «Trusteed» que autorizas, Trusteed lee tu catálogo, tu stock y los ajustes de la tienda.
- Un aviso cuando el módulo se instala (versiones de Magento y del módulo) o se desinstala, y los mensajes de soporte que envías desde el panel.

## Línea de comandos

| Comando | Qué hace |
|---------|----------|
| `bin/magento trusteed:check-webserver` | Comprueba que tu servidor web sirve bien `/.well-known/mcp.json` |
| `bin/magento trusteed:webhook:status` | Muestra la cola de entrega de pedidos |

## Desinstalación

```bash
bin/magento module:uninstall Trusteed_AgenticCommerce
```

Esto además avisa a Trusteed, y tu tienda sale del directorio público. Borra también la integración «Trusteed» en System → Integrations para revocar su acceso. Borrar los ficheros a mano, o `module:disable` más `composer remove`, no puede enviar ese aviso.

Para eliminar también los datos del módulo, borra la tabla `trusteed_webhook_outbox`, las columnas `trusteed_receipt_uri`, `trusteed_receipt_status` y `trusteed_browser_signature` de `sales_order` y el atributo de producto y categoría `is_agentic_visible`.

## Can AI agents buy here?

Esta pestaña dentro de **Trust** responde a una pregunta: cuando un agente de compra con IA visita tu tienda, ¿recibe lo que tú crees que recibe? Nunca muestra una nota única. Tres columnas, nunca promediadas, porque responden a preguntas distintas y pueden discrepar con razón:

| Columna | Qué es |
|---------|--------|
| **Lo que dicen otros** | El veredicto de un escáner externo, citado tal cual y nunca convertido a una escala nuestra |
| **Lo que prometes frente a lo que haces** | Comprobaciones que contrastan lo que tu tienda *anuncia* con lo que *responde de verdad*. Es lo que ningún escáner externo puede hacer: necesita tu tienda conectada |
| **Lo que hemos visto** | Tráfico real de agentes en la ventana elegida: qué agentes llegaron, qué herramientas usaron, hasta dónde llegaron y dónde fallaron |

Una comprobación que no pudo ejecutarse se muestra como **no comprobada**, con el motivo. Nunca se descarta en silencio ni cuenta como aprobada. Algunas comprobaciones necesitan tu tienda conectada, pedidos entregados o una compra de agente ya hecha; la página lo dice en lugar de dejar un hueco. El análisis externo se solicita una vez al día y cada resultado muestra su fecha. El detalle de cada comprobación está en la [Guía de usuario](docs/USER_GUIDE_ES.md).

## Registro de cambios

### 1.3.27

- **Seguridad: revisa tu tienda si actualizaste desde la 1.3.23 o anterior** con `setup:upgrade --keep-generated` o solo con `setup:static-content:deploy -f`: puede seguir sirviendo el puente WebMCP antiguo, que podía crear pedidos sin confirmación del comprador (solo con «Enable WebMCP Bridge» activado). Tras actualizar, desde la raíz de Magento ejecuta `find pub/static -name webmcp-bridge.min.js -exec sha256sum {} +`; si alguna línea **no** empieza por `78a6601200a9`, es un script antiguo: borra los ficheros publicados del módulo, despliega y vacía la caché (comandos más abajo).
- El panel del módulo ya no crea variables globales de JavaScript en la página de administración, donde podían chocar con otros scripts y dejar el panel en blanco.
- Corregido: el panel del módulo y los scripts WebMCP del escaparate, que las versiones anteriores publicaron atrasados. Los contadores dicen que las compras «necesitaron aprobación»; borrar las credenciales de pago guardadas pide confirmación; las herramientas WebMCP de pago (apagadas de serie) se registran ahora bien.
- Añadido: columna «Nombre declarado» de los agentes en «Mis ventas» y en agentes invitados (lo dice el propio agente; Trusteed no lo ha verificado).
- **Tras actualizar, desde la raíz de Magento, borra los ficheros publicados del módulo (`find pub/static var/view_preprocessed -type d -name Trusteed_AgenticCommerce -prune -exec rm -rf {} +`), en modo producción ejecuta `bin/magento setup:static-content:deploy -f` y después `bin/magento cache:flush`**; el despliegue por sí solo no los sobrescribe y se sigue sirviendo el JavaScript viejo. Sin cambios de base de datos.

### 1.3.26

- Solo empaquetado: el archivo de Composer ya no incluye las pruebas ni la configuración de CI. Sin cambios de código ni de base de datos.

### 1.3.25

- Añadido: `/.well-known/agent-card.json` lo sirve ahora el módulo: la agent card de Trusteed para tu tienda, comprobada como objeto JSON y servida sin cambios. Se guarda en caché en el servidor (ficha válida 5 minutos, fallo 1 minuto; una query string no la esquiva), de modo que la ruta no puede hacer que tu tienda llame a la API de Trusteed en cada petición. Si Trusteed no responde, devuelve un error o no conoce la tienda, contesta un 404 JSON (`agent_card_unavailable`), nunca HTML ni un 500; si el módulo no está conectado, se muestra la página 404 normal de Magento. `/llms.txt` la enlaza ahora, y los snippets del servidor web y la guía incluyen la ruta.
- Tests: las cinco clases de test de conformidad que CI excluía ahora se ejecutan en CI, y un test de transporte HTTPS real cubre redirecciones, comprobación del certificado, tamaño, tiempo máximo y cabeceras de firma. Suite unitaria: 882 tests, 3344 aserciones en PHP 8.2 y 8.3. `setup:di:compile` completo en modo producción: sin errores en Magento 2.4.7-p4 con PHP 8.3.
- Probada en una tienda de demostración (Magento 2.4.7-p4, PHP 8.3, modo developer): la ficha servida es idéntica, byte a byte, a la de la API; 30 peticiones con la ficha en caché hacen 0 llamadas a la API y 10 con la caché vacía hacen 1; los fallos probados responden 404 con un solo aviso; al volver a la 1.3.24 quedan los mismos ficheros y los mismos estados HTTP. No medido: modo producción, tráfico real, una compra, Magento 2.4.8, Adobe Commerce.
- Viniendo de la 1.3.24 no hay cambios en la base de datos: no hace falta `setup:upgrade` (desde la 1.3.20 o anteriores sigue haciendo falta). En modo producción ejecuta `bin/magento setup:di:compile` y después `bin/magento cache:flush`; en modo developer borra antes `generated/code/Trusteed/AgenticCommerce`. Esta versión no corrige nada más. Detalle completo en `CHANGELOG.md`.

### 1.3.24

- Seguridad: script del puente WebMCP 0.2.2. `window.WebMCP.checkout` ya no hace pedidos (el script 0.2.0 los hacía, sin confirmación del comprador); no envía ninguna petición y responde `requires_buyer_confirmation` con la URL del checkout de la tienda. El puente solo se ejecuta con «Enable WebMCP Bridge» activado.
- Corregido: el puente WebMCP se imprime ahora en las páginas de la tienda (antes no se imprimía nunca); `search` funciona para invitados mediante GraphQL anónimo (GraphQL debe estar activado); `estimateShipping` acepta `{shippingAddress}` y valida la dirección; los resultados de `search` incluyen `type`. Las herramientas se registran también en `window.toolManager` o `navigator.modelContext` cuando el navegador los expone.
- Corregido: de la 1.3.6 a la 1.3.23, `bin/magento setup:di:compile` fallaba en todas las tiendas con el módulo, con cualquier configuración, porque `Controller/Webmcp/Checkout.php` importaba una interfaz de un namespace que no existe. Si tu tienda funciona en modo producción, actualiza a la 1.3.24. Medido en Magento 2.4.7: la compilación completa falla con la 1.3.23 y termina con la 1.3.24. El mismo import hacía que `POST /trusteed/webmcp/checkout/` respondiera HTTP 500 en vez de 404.
- Corregido: el aviso de administración «enforcement not provisioned» se registra ahora para el área de administración (estaba registrado donde ese área no lo lee).
- Añadido: `/llms.txt` servido por el módulo, con enlaces a `/.well-known/mcp.json`, `/.well-known/ucp` y la skill de compra de Trusteed.
- Sin cambios en la base de datos. Tras actualizar ejecuta `bin/magento setup:upgrade && bin/magento setup:di:compile` y después `bin/magento cache:flush`. En modo producción ejecuta `bin/magento setup:static-content:deploy -f` antes de `cache:flush`; en modo developer borra antes `generated/code/Trusteed/AgenticCommerce`. Detalle completo en `CHANGELOG.md`.

### 1.3.23

- Documentación: las guías de usuario, instalación y referencia (EN y ES) describen ahora lo que hace el módulo. Ya no describen un menú «Trust Receipts», un verificador de recibos ni una insignia de recibo en la página del pedido: este módulo no incluye ninguno. Los recibos existen solo para las compras completadas por el checkout MCP de Trusteed con tu protección activada, y los pagos x402 están en pruebas (sin dinero real).
- Corregido: `etc/db_schema_whitelist.json` recoge el índice que Magento crea realmente para `(status, next_attempt_at, created_at)`.
- Sin cambios en la base de datos en esta versión. Si vienes de la 1.3.20 o anterior, ejecuta `bin/magento setup:upgrade`. En modo producción, ejecuta `bin/magento setup:static-content:deploy` y `bin/magento cache:flush` para que aparezcan los textos nuevos del panel.

### 1.3.22

- Cambiado: el script de herramientas de checkout incluido en el módulo registra las herramientas en `window.toolManager` cuando el navegador lo expone y, si no, en `modelContext`. No cambia nada si «Herramientas de checkout WebMCP» (en el admin: «WebMCP checkout tools») está desactivado.
- Sin cambios en la base de datos en esta versión. Si vienes de la 1.3.20 o anterior: ejecuta `bin/magento setup:upgrade` tras actualizar.
- Cambiado (panel): `get_site_map` y `get_page_content` pasan a rotularse como documentación de Trusteed («Consultar el mapa del sitio de Trusteed» / «Leer una página de Trusteed»), no como páginas de tu tienda. Las tres herramientas de checkout declaran ahora un `outputSchema` `{type:"object"}`.

### 1.3.21

- Seguridad: la integración «Trusteed» ya no recibe ningún permiso `Magento_Sales::*` en una tienda real (el conector solo lee catálogo, stock y ajustes de la tienda). `bin/magento setup:upgrade` recorta una integración existente; su token no se toca.
- Añadido: cuando un agente de navegador firma su navegación con Web Bot Auth pero no la petición final que hace el pedido, la firma verificada se recuerda 30 minutos en la sesión del servidor de tu tienda, ligada al mismo carrito. Cada pedido guarda un breve rastro de la comprobación de la firma en una columna nueva `trusteed_browser_signature`; ejecuta `bin/magento setup:upgrade` tras actualizar.
- Seguridad: solo se recuerda una firma verificada y nada de lo que envía el navegador puede crearla.
- Añadido: nueva pestaña «Agencias con acceso» en Ajustes del panel: ves qué agencias pueden consultar los datos de tu tienda, cuándo accedió cada una por última vez y su registro de accesos. Puedes confirmar un acceso pendiente o retirarlo cuando quieras.
- Añadido: «Sales by agent»: pedidos de agentes confirmados en los últimos 30 días, por agente y por canal. Aparece cuando Trusteed tiene los datos.
- Añadido: un selector del peldaño de confianza de tus reglas para agentes y la opción de bloquear o permitir un agente concreto.
- Cambiado: los importes de las reglas se muestran en la moneda de la tienda y no en céntimos, y el aviso de campo obligatorio sale solo si el campo falta.
- Cambiado: cuando una cifra no se puede medir, el panel dice «no medido» en lugar de mostrar un 0.
- Cambiado: textos más claros de las acciones de agentes en los recibos y en las pantallas de peldaños y de agentes.

### 1.3.20

- Nuevo: en Tiendas > Ajustes > Configuración > Trusteed > Agentic Commerce > Store policy pages puedes elegir las páginas donde tu tienda publica sus condiciones, su política de privacidad y la información de devoluciones y desistimiento. El módulo comunica sus direcciones a Trusteed; de cada una que dejes vacía, no se envía nada.

El historial completo de todas las versiones está en [CHANGELOG.md](CHANGELOG.md) (en inglés).


## Soporte

- Correo: support@trusteed.xyz
- El botón de soporte dentro del panel de Trusteed
- Issues de GitHub: [github.com/Trusteedxyz/agentic-commerce-magento/issues](https://github.com/Trusteedxyz/agentic-commerce-magento/issues)

## Licencia

Open Software License 3.0 (OSL-3.0). Consulta [LICENSE](LICENSE) para el texto completo.
