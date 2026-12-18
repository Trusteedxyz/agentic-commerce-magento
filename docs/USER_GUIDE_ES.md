# Guía de Usuario — Trusteed Agentic Commerce para Magento 2

Versión 1.3.23

---

## Tabla de Contenidos

1. [Descripción General](#1-descripción-general)
2. [Cómo Funciona el Comercio con Agentes IA](#2-cómo-funciona-el-comercio-con-agentes-ia)
3. [Panel de Administración](#3-panel-de-administración)
4. [Mis ventas](#4-mis-ventas)
5. [A quién le vendo](#5-a-quién-le-vendo)
6. [Mis reglas](#6-mis-reglas)
7. [Métodos de pago](#7-métodos-de-pago)
8. [Seguridad](#8-seguridad)
9. [Ajustes](#9-ajustes)
10. [Trust Receipts (Recibos de Confianza)](#10-trust-receipts-recibos-de-confianza)
11. [Ver Pedidos de Agentes en el Magento Estándar](#11-ver-pedidos-de-agentes-en-el-magento-estándar)
12. [HITL — Aprobaciones Humanas en el Proceso](#12-hitl--aprobaciones-humanas-en-el-proceso)
13. [Preguntas Frecuentes](#13-preguntas-frecuentes)

---

## 1. Descripción General

Trusteed Agentic Commerce conecta su tienda Magento con asistentes de compras IA
como Claude, ChatGPT y otros agentes compatibles con MCP. Cuando un cliente le pide
a su asistente IA que "compre un widget azul en [su tienda]", el agente:

1. Descubre su tienda a través del manifiesto MCP en `/.well-known/mcp.json`
2. Navega por su catálogo y añade artículos al carrito
3. Valida el pedido con sus reglas (límites de precio, agentes permitidos, umbrales HITL)
4. Completa la compra. Si pasó por el checkout MCP de Trusteed y su protección está activada, Trusteed emite un recibo firmado de esa compra

Usted controla las reglas y ve la actividad de los agentes desde el menú **Trusteed** del administrador.

---

## 2. Cómo Funciona el Comercio con Agentes IA

```
Cliente → Agente IA → Descubrimiento MCP → Su Tienda Magento
                              ↓
                    Motor de Reglas Trusteed
                              ↓
                    Pedido Creado en Magento
```

Cuando la compra pasó por el checkout MCP de Trusteed y su protección está activada, Trusteed emite además un recibo firmado.

**Conceptos clave:**

| Término                  | Significado                                                                                                                                       |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Agente**               | Un asistente IA (Claude, ChatGPT, etc.) que actúa en nombre de un cliente                                                                         |
| **MCP**                  | Model Context Protocol — el estándar abierto que los agentes usan para interactuar con tiendas                                                    |
| **Trust Receipt**        | Registro firmado de una compra de agente completada por el checkout MCP de Trusteed, emitido una vez activada su protección                       |
| **Regla**                | Una restricción definida por el comerciante (valor máximo, agentes permitidos, umbral HITL)                                                       |
| **HITL**                 | Human-in-the-Loop: la regla R043 pausa la compra de un agente hasta que usted la apruebe o la rechace (opcionalmente solo a partir de un importe) |
| **Modo de cumplimiento** | `observe` = solo registrar; `enforce` = bloquear pedidos que infrinjan reglas                                                                     |

---

## 3. Panel de Administración

**Ruta:** Trusteed → Inicio

El panel es su punto de partida. Muestra:

- **Estado de conexión** — banner verde que confirma que su tienda está conectada a Trusteed
- **Store ID** — su identificador único en la red Trusteed
- **Accesos rápidos** — atajos a las cuatro secciones principales

### Estados del banner de conexión

| Banner                          | Significado                                                                             |
| ------------------------------- | --------------------------------------------------------------------------------------- |
| Verde "Your store is connected" | La tienda está activa y recibiendo tráfico de agentes                                   |
| Amarillo "Connection pending"   | El Asistente de Configuración no se ha completado — vaya a Trusteed → Conecta tu tienda |
| Rojo "Store disconnected"       | Credenciales de API no válidas o API de Trusteed inaccesible                            |

---

## 4. Mis ventas

**Ruta:** Trusteed → Mis ventas

Esta sección muestra los pedidos de su tienda y lo que hacen sus agentes. Tiene cinco pestañas:

### Pestaña My orders (Mis pedidos)

Lista todos los pedidos de su tienda, de personas y de agentes, con el canal (Agente · MCP / UCP / ACP / WebMCP / pago en navegador). Columnas: Nº pedido, Canal, Estado, Total, Quién compró, Fecha.

Todos los pedidos aparecen aquí **y** en la lista estándar de
**Ventas → Pedidos**. Son pedidos normales de Magento y siguen su flujo de
cumplimiento habitual.

### Pestaña AI sales (Ventas IA)

Los recibos firmados de las compras que los agentes completaron por el checkout MCP de Trusteed: con su
estado, legibles campo a campo y descargables en ZIP.

### Pestaña Keys (Claves)

Claves API emitidas a plataformas IA para acceder al endpoint MCP de su tienda.
Cada clave está vinculada a una plataforma de agente específica y puede revocarse
individualmente.

### Pestaña Audit (Auditoría)

Registro de auditoría por pedido que muestra cada evaluación de regla, verificación
de token y decisión de cumplimiento para cada pedido de agente.

### Pestaña Por aprobar

Compras de agentes pausadas por la regla R043, a la espera de que usted las apruebe o rechace (vea §12).

---

## 5. A quién le vendo

**Ruta:** Trusteed → Agentes

Gestione qué agentes IA tienen permitido comprar en su tienda.

### Lista de agentes

Muestra todos los agentes que han accedido a su tienda, con:

- DID del agente (identificador descentralizado)
- Plataforma (Claude, ChatGPT, etc.)
- Primera visita / última visita
- Estado (Permitido / Bloqueado)
- Número de pedidos

### Bloquear un agente

Haga clic en cualquier fila de agente y cambie el interruptor de **Estado** a
**Bloqueado**. El agente recibirá una decisión `BLOCK` en su próximo intento de
pedido. Los pedidos completados existentes no se ven afectados.

### Niveles de identidad del agente

| Nivel        | Descripción                                                                  |
| ------------ | ---------------------------------------------------------------------------- |
| `verified`   | El agente presentó un token de identidad criptográfica válido                |
| `unverified` | El agente se identificó pero el token no pudo verificarse criptográficamente |
| `anonymous`  | No se presentó identidad de agente                                           |

Puede configurar niveles mínimos de confianza en **Mis reglas**.

---

## 6. Mis reglas

**Ruta:** Trusteed → Mis reglas

Las reglas definen cómo se evalúan los pedidos de agentes antes de realizarse.
Cada regla puede estar en modo `observe` (solo registrar) o `enforce` (bloquear infracciones).

### Reglas comunes

| Código | Nombre                              | Descripción                                                                                               |
| ------ | ----------------------------------- | --------------------------------------------------------------------------------------------------------- |
| R001   | Agente verificado obligatorio       | Exige un agente comprador identificado criptográficamente; rechaza agentes anónimos                       |
| R005   | Bloqueo de agente revocado          | Bloquea los agentes revocados o suspendidos                                                               |
| R007   | Señal de abuso entre comercios      | Bloquea agentes que arrastran una señal de abuso levantada en otros comercios                             |
| R011   | Checkouts fallidos repetidos        | Bloquea agentes con demasiados intentos de checkout fallidos recientes                                    |
| R022   | Restricción de vía de pago          | Restringe qué métodos o vías de pago admite el checkout de agente                                         |
| R030   | Controles simples                   | Tope de importe (impuestos y envío incluidos) y países permitidos, en una sola regla                      |
| R032   | Lista de categorías bloqueadas      | Bloquea las compras de agente en las categorías que usted liste (alcohol, tabaco, armas, adulto)          |
| R035   | Importe máximo de pedido            | Limita el importe total de un pedido de agente, impuestos y envío incluidos                               |
| R042   | Máximo de pedidos por agente al día | Limita los pedidos con éxito por agente cada 24 h — complementa a R011, que cuenta los fallos             |
| R043   | Aprobación de checkout obligatoria  | Pausa la compra de un agente hasta que usted la apruebe (HITL), opcionalmente solo a partir de un importe |

Los códigos y nombres de arriba son los canónicos. Un código significa lo mismo en
todas las plataformas, así que `R035` es el tope de importe en todas — no deduzca
una regla por su número. El motor trae **46** reglas en total; esta tabla es el
subconjunto que los comercios configuran más a menudo.

### Modos de regla

- **Observe**: la regla evalúa y registra su veredicto, pero nunca bloquea un pedido.
  Úselo al desplegar inicialmente una regla para entender su impacto antes de aplicarla.
- **Enforce**: la regla bloquea o escala los pedidos que la infringen.

### Cambiar una regla al modo enforce

1. Navegue a **Trusteed → Mis reglas**
2. Haga clic en la regla que desea aplicar
3. Cambie **Modo** de `observe` a `enforce`
4. Haga clic en **Guardar**

> **Consejo:** Comience con todas las reglas en modo `observe` durante al menos 7 días.
> Revise el registro de auditoría en **Mis ventas → Auditoría** para entender cuántos
> pedidos se habrían visto afectados antes de cambiar a `enforce`.

---

## 7. Métodos de pago

**Ruta:** Trusteed → Métodos de pago

Aquí conecta y activa las vías de cobro que acepta de agentes, con sus propias credenciales; también puede desactivar o desconectar cada una cuando quiera. El dinero va a su cuenta y Trusteed no lo toca. x402: en pruebas (sin dinero real).

---

## 8. Seguridad

**Ruta:** Trusteed → Confianza, pestaña Seguridad.

La página de Seguridad le ofrece visibilidad y control sobre quién accede a su tienda.

### Registro de auditoría

Un registro cronológico de cada interacción de agente:

- Marca temporal
- Identidad del agente
- Acción (navegar / añadir al carrito / pago / cobro)
- Resultado de la evaluación de reglas (ALLOW / BLOCK / ESCALATE)
- ID de Trust Receipt (cuando la compra tiene recibo)

### Estado de webhooks

El estado de la cola de webhooks se muestra en **Trusteed → Confianza**.

---

## 9. Ajustes

**Ruta:** Trusteed → Ajustes

### Modo de fallo del sistema de cumplimiento

Controla qué sucede con los pedidos de agentes cuando la API de Trusteed es temporalmente inaccesible. Un pago de una persona nunca se bloquea por una caída. Por defecto: `enforce`; el Asistente de Configuración no lo escribe y no hay campo en el administrador (vea `trusteed/enforcement/failure_mode` en el Manual de Referencia).

| Modo      | Comportamiento                                                                                                                       |
| --------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| `observe` | Si la API está caída, los pedidos de agentes se permiten y quedan registrados, salvo los que se bloquean en cualquier modo (reglas con firma no válida, o pedido que presenta un token de agente sin copia de reglas). Use en entornos de bajo riesgo. |
| `enforce` | Si la API está caída, todos los pedidos de agentes se bloquean. Use en entornos de alto valor o regulados.                           |

Cuando la API es inaccesible, este módulo recurre a su evaluador offline incluido
(`Enforcement/OfflineSafetyValveEvaluator.php`), que resuelve nueve reglas por sí
solo: **R014** (solo la dimensión de país — la de historial de cancelaciones
necesita consultar el backend), **R018**, **R019**, **R020**, **R025**, **R027**,
**R028**, **R029** y **R030**. Esas nueve siguen funcionando con cualquiera de los
dos modos de arriba.

El resto de reglas necesita el backend, **incluidas R001 y R007** — con `observe`
se omiten, y con `enforce` el pedido lo bloquea la configuración de arriba en
lugar de evaluarse.

### Orden de los métodos de pago

Vea [Métodos de pago](#7-métodos-de-pago).

---

## 10. Trust Receipts (Recibos de Confianza)

**Ruta:** Trusteed → Mis ventas → Ventas IA

Cuando un agente completa una compra por el checkout MCP de Trusteed en una tienda con la protección activada
(**Trusteed → Inicio → Activar mi protección**), Trusteed emite un recibo firmado de esa compra. No todos los
pedidos tienen recibo: las otras vías de compra (ACP REST, WebMCP, pago en el navegador, un checkout normal) se
miden por separado, y no se firma nada antes de activar la protección.

Un recibo es un registro firmado de lo ocurrido y de lo que decidieron sus reglas. Por sí solo no prueba el
pago ni quién tiene razón en una disputa, y no es una firma ni un sello de tiempo electrónicos cualificados.

### Comprobar un recibo

Este módulo no incluye un verificador de recibos ni añade ningún menú «Trust Receipts» a Magento. Para
comprobar un recibo sin conexión, use los verificadores de código abierto de Trusteed: `@trusteed/verifier`
(npm) o `trusteed-verifier` (PyPI).

> **El verificador de recibos para Magento es un módulo aparte, previsto y aún no publicado.**

---

## 11. Ver Pedidos de Agentes en el Magento Estándar

Los pedidos de agentes son pedidos normales de Magento y aparecen en
**Ventas → Pedidos** junto a los pedidos realizados por humanos. No se marcan en la lista de pedidos ni en la página del pedido. El módulo guarda la dirección del recibo, cuando la hay, en la columna `trusteed_receipt_uri` de `sales_order`, que se lee por la API REST como atributo de extensión del pedido.

Usted tramita, factura y envía los pedidos de agentes exactamente como cualquier
otro pedido. Cuando envíe un pedido, Trusteed es notificado automáticamente
a través de la bandeja de salida de webhooks. (Requiere el cron de Magento en marcha.)

---

## 12. HITL — Aprobaciones Humanas en el Proceso

Cuando la regla **R043** está activa en modo `enforce`, la compra de agente que cubre (todas, o solo las que
superan el importe que usted fije) no se crea automáticamente. En su lugar:

1. El agente recibe una respuesta de «aprobación del comerciante pendiente»
2. La compra aparece en **Trusteed → Mis ventas → Por aprobar**, con el tiempo que le queda antes de caducar

### Aprobar una compra pendiente

1. Abra **Trusteed → Mis ventas → Por aprobar**
2. Revise la compra y el agente
3. Pulse **Aprobar** o **Rechazar**

Si caduca, el agente tendrá que empezar de nuevo.

### Configurar el umbral

El importe y la validez de la aprobación se fijan en **Trusteed → Mis reglas**, regla R043.

---

## 13. Preguntas Frecuentes

**P: ¿Los pedidos de agentes cuentan para mis análisis e informes de Magento?**

Sí. Los pedidos de agentes son pedidos estándar de Magento y aparecen en todos los
informes estándar (Ventas → Informes, Business Intelligence, etc.).

**P: ¿Pueden los agentes aplicar códigos de descuento?**

Sí, como cualquier cliente. La regla **R017** (detectar búsqueda repetida de descuentos) puede bloquear a un agente que prueba códigos una y otra vez; no mantiene una lista de códigos permitidos.

**P: ¿Qué ocurre con los pedidos de agentes si Trusteed está caído?**

Depende de su configuración de **Modo de fallo del sistema de cumplimiento**
(consulte Ajustes). En modo `observe`, los pedidos de agentes se procesan y quedan registrados. En
modo `enforce`, los pedidos de agentes se bloquean hasta que se restaure la
conectividad.

**P: ¿Puedo limitar qué productos pueden comprar los agentes?**

Sí — configure la regla **R032 (Lista de categorías bloqueadas)** en **Mis reglas**.
Bloquea las categorías que usted liste. (`R007` es otra regla distinta: bloquea
agentes que arrastran una señal de abuso entre comercios.)

**P: ¿Cómo se gestionan los pagos de los agentes?**

Los agentes pagan con los métodos de pago de su propia tienda, por su checkout normal de Magento. Trusteed nunca toca su dinero ni los números de tarjeta. Los pagos en moneda digital por x402 están en pruebas (sin dinero real).

**P: ¿Se comparten los datos de mis clientes con los agentes IA?**

No. Los agentes reciben información de productos y precios, pero nunca datos
personales (PII) de los clientes. Los datos de confirmación del pedido se
proporcionan al agente tras una compra exitosa, limitados a lo necesario para
que el cliente reciba su confirmación de compra.

**P: ¿Cómo puedo abrir un caso de soporte?**

Envíe un correo a support@trusteed.xyz con su Store ID (visible en
**Trusteed → Inicio**), el ID de pedido o URI del Trust Receipt, y una descripción
del problema.
