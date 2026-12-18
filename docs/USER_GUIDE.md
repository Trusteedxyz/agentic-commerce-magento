# User Guide — Trusteed Agentic Commerce for Magento 2

Version 1.3.23

---

## Table of Contents

1. [Overview](#1-overview)
2. [How AI Agent Commerce Works](#2-how-ai-agent-commerce-works)
3. [Admin Dashboard](#3-admin-dashboard)
4. [My Sales (Mis ventas)](#4-my-sales-mis-ventas)
5. [Who I Sell To (A quién le vendo)](#5-who-i-sell-to-a-quién-le-vendo)
6. [My Rules (Mis reglas)](#6-my-rules-mis-reglas)
7. [Payment Methods (Métodos de pago)](#7-payment-methods-métodos-de-pago)
8. [Security (Seguridad)](#8-security-seguridad)
9. [Settings (Ajustes)](#9-settings-ajustes)
10. [Trust Receipts](#10-trust-receipts)
11. [Viewing Agent Orders in Standard Magento](#11-viewing-agent-orders-in-standard-magento)
12. [HITL — Human-in-the-Loop Approvals](#12-hitl--human-in-the-loop-approvals)
13. [Frequently Asked Questions](#13-frequently-asked-questions)

---

## 1. Overview

Trusteed Agentic Commerce connects your Magento store to AI shopping assistants
such as Claude, ChatGPT, and other MCP-compatible agents. When a customer asks
their AI assistant to "buy a blue widget from [your store]", the agent:

1. Discovers your store via the MCP manifest at `/.well-known/mcp.json`
2. Browses your catalog and adds items to a cart
3. Validates the order against your rules (price limits, allowed agents, HITL thresholds)
4. Completes the purchase. If it went through Trusteed's MCP checkout and your protection is activated, Trusteed issues a signed receipt for it

You control the rules and see agent activity from the **Trusteed** admin menu.

---

## 2. How AI Agent Commerce Works

```
Customer → AI Agent → MCP Discovery → Your Magento Store
                              ↓
                    Trusteed Rule Engine
                              ↓
                    Order Created in Magento
```

When the purchase went through Trusteed's MCP checkout and your protection is activated, Trusteed also issues a signed receipt.

**Key concepts:**

| Term                 | Meaning                                                                                                                  |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| **Agent**            | An AI assistant (Claude, ChatGPT, etc.) acting on behalf of a customer                                                   |
| **MCP**              | Model Context Protocol — the open standard agents use to interact with stores                                            |
| **Trust Receipt**    | A signed record of an agent purchase completed through Trusteed's MCP checkout, issued once your protection is activated |
| **Rule**             | A merchant-defined constraint (max order value, allowed agents, HITL threshold)                                          |
| **HITL**             | Human-in-the-Loop — rule R043 pauses an agent purchase until you approve or reject it (optionally only from an amount)   |
| **Enforcement mode** | `observe` = log only; `enforce` = block orders that violate rules                                                        |

---

## 3. Admin Dashboard

**Path:** Trusteed → Home

The dashboard is your starting point. It shows:

- **Connection status** — green banner confirms your store is connected to Trusteed
- **Store ID** — your unique identifier in the Trusteed network
- **Quick links** — shortcuts to the four main sections

### Connection banner states

| Banner                          | Meaning                                                   |
| ------------------------------- | --------------------------------------------------------- |
| Green "Your store is connected" | Store is live and receiving agent traffic                 |
| Yellow "Connection pending"     | Setup not completed — go to Trusteed → Connect your store |
| Red "Store disconnected"        | API credentials invalid or Trusteed API unreachable       |

---

## 4. My Sales (Mis ventas)

**Path:** Trusteed → My sales

This section shows your store's orders and what your agents are doing. It has five tabs:

### My orders tab

Lists all the orders of your store, from people and from agents, with the channel (Agent · MCP / UCP / ACP / WebMCP / in-browser payment). Columns: Order no., Channel, Status, Total, Who bought, Date.

Every order appears here **and** in the standard **Sales → Orders** list.
They are normal Magento orders — they go through your standard fulfillment workflow.

### AI sales tab

The signed receipts of purchases agents completed through Trusteed's MCP checkout: listed with their
status, readable field by field and downloadable as a ZIP.

### Keys tab

API keys issued to AI platforms for accessing your store's MCP endpoint. Each key
is scoped to a specific agent platform and can be revoked individually.

### Audit tab

A per-order audit trail showing every rule evaluation, token verification, and
enforcement decision for each agent order.

### To approve tab

Agent purchases paused by rule R043, waiting for you to approve or reject them (see §12).

---

## 5. Who I Sell To (A quién le vendo)

**Path:** Trusteed → Agents

Manage which AI agents are allowed to purchase in your store.

### Agent list

Shows all agents that have accessed your store, with:

- Agent DID (decentralized identifier)
- Platform (Claude, ChatGPT, etc.)
- First seen / last seen dates
- Status (Allowed / Blocked)
- Order count

### Blocking an agent

Click on any agent row and toggle the **Status** switch to **Blocked**. The agent
will receive a `BLOCK` decision on its next order attempt. Existing completed orders
are not affected.

### Agent identity levels

| Level        | Description                                                               |
| ------------ | ------------------------------------------------------------------------- |
| `verified`   | Agent presented a valid cryptographic identity token                      |
| `unverified` | Agent identified itself but token could not be cryptographically verified |
| `anonymous`  | No agent identity presented                                               |

You can configure minimum trust levels in **My rules**.

---

## 6. My Rules (Mis reglas)

**Path:** Trusteed → My rules

Rules define how agent orders are evaluated before they are placed. Each rule can
be in `observe` mode (log only) or `enforce` mode (block violations).

### Common rules

| Rule Code | Name                             | Description                                                                             |
| --------- | -------------------------------- | --------------------------------------------------------------------------------------- |
| R001      | Verified Agent Required          | Requires a cryptographically identified buying agent; rejects anonymous agents          |
| R005      | Revoked Agent Block              | Blocks agents that have been revoked or suspended                                       |
| R007      | Cross-Merchant Abuse Signal      | Blocks agents carrying an abuse signal raised across merchants                          |
| R011      | Repeat Failed Checkout           | Blocks agents with too many recent failed checkout attempts                             |
| R022      | Payment Rail Restriction         | Restricts which payment methods or rails agent checkout may use                         |
| R030      | Simple Controls                  | Basic max-amount (taxes and shipping included) and allowed-country controls in one rule |
| R032      | Category Blocklist               | Blocks agent purchases in categories you list (alcohol, tobacco, weapons, adult)        |
| R035      | Max Order Value                  | Caps the total amount of an agent order, taxes and shipping included                    |
| R042      | Max Orders Per Agent Per Day     | Caps successful orders per agent per 24 h — complements R011, which counts failures     |
| R043      | Agent Checkout Approval Required | Pauses an agent purchase until you approve it (HITL), optionally only from an amount    |

Codes and names above are the canonical ones. A rule code means the same thing on
every platform, so `R035` is the amount cap everywhere — do not read a code by its
number. The engine ships **46** rules in total; this table is the subset merchants
configure most often.

### Rule modes

- **Observe**: the rule evaluates and logs its verdict, but never blocks an order.
  Use this when initially deploying a rule to understand its impact before enforcing.
- **Enforce**: the rule blocks or escalates orders that violate it.

### Switching a rule to enforce mode

1. Navigate to **Trusteed → My rules**
2. Click the rule you want to enforce
3. Toggle **Mode** from `observe` to `enforce`
4. Click **Save**

> **Tip:** Start with all rules in `observe` mode for at least 7 days. Review the
> audit log in **My sales → Audit** to understand how many orders would have been
> affected before switching to `enforce`.

---

## 7. Payment Methods (Métodos de pago)

**Path:** Trusteed → Payment methods

Here you connect and turn on the payment rails you accept from agents, with your own credentials; you can also turn each one off or disconnect it at any time. The money goes to your account and Trusteed does not touch it. x402: in testing (no real money).

---

## 8. Security (Seguridad)

**Path:** Trusteed → Trust, Security tab.

The Security page gives you visibility and control over who accesses your store.

### Audit log

A chronological record of every agent interaction:

- Timestamp
- Agent identity
- Action (browse / add-to-cart / checkout / payment)
- Rule evaluation outcome (ALLOW / BLOCK / ESCALATE)
- Trust Receipt ID (when the purchase has a receipt)

### Webhook status

The webhook queue status is shown on **Trusteed → Trust**.

---

## 9. Settings (Ajustes)

**Path:** Trusteed → Settings

### Enforcement system failure mode

Controls what happens to agent orders when the Trusteed API is temporarily unreachable. A human checkout is never blocked by an outage. Default: `enforce`; the Setup Wizard does not write it and there is no field for it in the admin (see `trusteed/enforcement/failure_mode` in the Reference Manual).

| Mode      | Behavior                                                                                                               |
| --------- | ---------------------------------------------------------------------------------------------------------------------- |
| `observe` | If the API is down, agent orders are allowed through and logged, except those blocked in any mode (rules with an invalid signature, or an order that presents an agent token when no rules copy is available). Use in low-risk environments. |
| `enforce` | If the API is down, all agent orders are blocked. Use in high-value or regulated environments.                         |

When the API is unreachable this module falls back to its bundled offline
evaluator (`Enforcement/OfflineSafetyValveEvaluator.php`), which decides nine
rules on its own: **R014** (country dimension only — the cancellation-history
dimension needs a backend lookup), **R018**, **R019**, **R020**, **R025**,
**R027**, **R028**, **R029** and **R030**. Those nine keep working under either
mode above.

Every other rule needs the backend, **including R001 and R007** — under
`observe` they are skipped, and under `enforce` the order is blocked by the
setting above rather than evaluated.

### Payment method order

See [Payment Methods](#7-payment-methods-métodos-de-pago).

---

## 10. Trust Receipts

**Path:** Trusteed → My sales → AI sales

When an agent completes a purchase through Trusteed's MCP checkout in a store with protection activated
(**Trusteed → Home → Activate my protection**), Trusteed issues a signed receipt for it. Not every order
gets one: other purchase routes (ACP REST, WebMCP, in-browser payment, an ordinary checkout) are measured
separately, and nothing is signed before you activate your protection.

A receipt is a signed record of what happened and of what your rules decided. On its own it does not prove
payment or who is right in a dispute, and it is not a qualified electronic signature or timestamp.

### Checking a receipt

This module does not include a receipt verifier and adds no "Trust Receipts" menu to Magento. To check a
receipt offline, use Trusteed's open-source verifiers: `@trusteed/verifier` (npm) or `trusteed-verifier` (PyPI).

> **The Magento receipt verifier is a separate module, planned and not yet published.**

---

## 11. Viewing Agent Orders in Standard Magento

Agent orders are normal Magento orders and appear in **Sales → Orders** alongside
human-placed orders. They are not marked in the order grid or on the order page. The module stores the receipt address, when there is one, in the `trusteed_receipt_uri` column of `sales_order`, readable through the REST API as an order extension attribute.

You fulfill, invoice, and ship agent orders exactly as you would any other order.
When you ship an order, Trusteed is automatically notified via the webhook outbox. (Magento cron must be running.)

---

## 12. HITL — Human-in-the-Loop Approvals

When rule **R043** is on in `enforce` mode, an agent purchase that it covers (all of them, or only those
from the amount you set) is not created automatically. Instead:

1. The agent receives a "pending merchant approval" response
2. The purchase appears in **Trusteed → My sales → To approve**, with the time left before it expires

### Approving a pending purchase

1. Open **Trusteed → My sales → To approve**
2. Review the purchase and the agent
3. Click **Approve** or **Reject**

If it expires, the agent has to start again.

### Configuring the threshold

Set the amount and the approval validity in **Trusteed → My rules**, rule R043.

---

## 13. Frequently Asked Questions

**Q: Do agent orders count toward my Magento analytics and reports?**

Yes. Agent orders are standard Magento orders and appear in all standard reports
(Sales → Reports, Business Intelligence, etc.).

**Q: Can agents apply discount codes?**

Yes, like any customer. Rule **R017** (detect repeated discount searching) can block an agent that keeps trying codes; it does not keep a list of allowed codes.

**Q: What happens to agent orders if Trusteed is down?**

This depends on your **Enforcement failure mode** setting (see Settings). In
`observe` mode, agent orders proceed and are logged. In `enforce` mode, agent orders are blocked
until connectivity is restored.

**Q: Can I limit which products agents can purchase?**

Yes — configure rule **R032 (Category Blocklist)** in **My rules**. It blocks the
categories you list. (`R007` is a different rule: it blocks agents carrying a
cross-merchant abuse signal.)

**Q: How are agent payments handled?**

Agents pay with your store's own payment methods, through your normal Magento checkout. Trusteed never handles your money or card numbers. x402 digital-currency payments are in testing (no real money).

**Q: Is my customer data shared with AI agents?**

No. Agents receive product and pricing information but are never given customer PII.
Order confirmation data is provided to the agent after a successful purchase, scoped
to what is necessary for the customer to receive their purchase confirmation.

**Q: How do I get a support case reviewed?**

Email support@trusteed.xyz with your Store ID (visible on **Trusteed → Home**),
the order ID or Trust Receipt URI, and a description of the issue.
