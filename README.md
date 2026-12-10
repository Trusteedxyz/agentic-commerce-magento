**English** | [Español](README.es.md) | [Français](README.fr.md) | [Deutsch](README.de.md)

# Trusteed Agentic Commerce for Magento 2

AI agents are a new kind of online shopper. With Trusteed, the network that connects businesses and agents, they can buy from your store on your terms.

- Set your business rules: who can buy, up to what amount, which categories you don't offer to agents, price limits, stock levels that protect you from fraudulent agents, and more.
- Get signed receipts. Each agent purchase made over MCP through Trusteed produces a cryptographically signed, verifiable receipt in which any later change to its contents is detected. It records what the agent did; on its own it is not a qualified electronic signature or timestamp, so it isn't ready-made dispute evidence for a bank or court.
- See what agents do: how much they spend, what they buy and how often.
- Block agents that look dangerous or cause problems.
- Digital-currency payments through the x402 protocol are in sandbox (test value only); they are not available for real purchases.
- Let agents buy from your store through the Trusteed network, which carries the identity, the rules and, for purchases agents make over MCP, the receipt. Payment still goes through your existing Magento payment methods.

## Video guide

[![Video guide: installing and setting up Trusteed for Magento 2](https://img.youtube.com/vi/VoVc5h3S7PU/maxresdefault.jpg)](https://youtu.be/VoVc5h3S7PU)

**[Watch the screencast](https://youtu.be/VoVc5h3S7PU)**: installation and configuration of module 1.3.16, about 6 minutes.

## Screenshots

| Dashboard | Agent Sales | Business Rules |
|-----------|------------|----------------|
| ![Dashboard](docs/screenshots/screenshot-02-dashboard.png) | ![Sales](docs/screenshots/screenshot-04-ventas.png) | ![Rules](docs/screenshots/screenshot-05-rules.png) |

| Agents | Rules & Toggles | Trust Receipts |
|--------|----------------|----------------|
| ![Agents](docs/screenshots/screenshot-06-agentes.png) | ![Rules Detail](docs/screenshots/screenshot-07-rules-detail.png) | ![Trust Receipts](docs/screenshots/screenshot-08-trust-receipts.png) |

| Setup Wizard | Setup Config |
|-------------|-------------|
| ![Setup](docs/screenshots/screenshot-01-setup-wizard.png) | ![Config](docs/screenshots/screenshot-03-setup-wizard-config.png) |

| AI Sales: Automated receipts list |
|--------------------------------------|
| ![Receipts list](docs/screenshots/screenshot-09-receipts-list.png) |

An order an agent places over MCP through Trusteed gets a signed trust receipt, listed under **Trusteed → My sales → Recibos de venta** with its verification status and receipt URI. From the list you can open a receipt's detail to read its fields and copy the raw JWS. Standalone public verification of an arbitrary JWS does not have a dedicated endpoint yet. Other purchase routes (ACP REST, WebMCP, browser payment) are measured separately. Coverage is measured and published at /status and /api/v1/health (`trust_receipt_coverage`).

## Features

- MCP endpoint at `/.well-known/mcp.json`, discovered automatically by AI agent platforms.
- Webhook outbox: order, shipment and refund delivery to the Trusteed backend, with automatic retry and backoff.
- Agent token verification: the agent's identity is checked on every checkout request.
- Enforcement gate (HITL): when the backend's R043 rule fires, the order is held for human approval instead of being submitted.
- Trust receipts: each agent purchase made over MCP through Trusteed produces a receipt signed with Ed25519; other purchase routes are measured separately.
- Admin dashboard: a single-page app showing agent sessions, sales, rules and health status.
- Audit log: every agent interaction is recorded with its identity and verdict.

## Documentation

- [Installation Guide](docs/INSTALLATION_GUIDE.md) ([ES](docs/INSTALLATION_GUIDE_ES.md)): requirements, install, connect, verify, troubleshoot.
- [User Guide](docs/USER_GUIDE.md) ([ES](docs/USER_GUIDE_ES.md)): day-to-day use of the admin panel and business rules.
- [Reference Manual](docs/REFERENCE_MANUAL.md) ([ES](docs/REFERENCE_MANUAL_ES.md)): endpoints, config paths, CLI commands, data model.

## Compatibility

| Magento version | PHP | Status |
|-----------------|-----|--------|
| Open Source 2.4.7 | 8.2, 8.3 | ✅ Supported |
| Open Source 2.4.8 | 8.2, 8.3 | ✅ Supported |
| Adobe Commerce 2.4.7 | 8.2, 8.3 | ✅ Supported |
| Adobe Commerce 2.4.8 | 8.2, 8.3 | ✅ Supported |

## Requirements

- Magento Open Source or Adobe Commerce 2.4.7+
- PHP 8.2 or 8.3
- A Trusteed account ([sign up free at trusteed.xyz](https://trusteed.xyz))

## Installation

### Via Composer (from GitHub, no Packagist listing yet)

This package is **not published on Packagist yet**, so Composer cannot resolve it by
name alone. First add the repository to the `composer.json` of your Magento project:

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/Trusteedxyz/agentic-commerce-magento" }
  ]
}
```

Then install it:

```bash
composer require trusteed/agentic-commerce-magento:^1.2
bin/magento module:enable Trusteed_AgenticCommerce
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

### Manual upload

1. **Download the installable `.zip`** from the
   [**⬇ latest GitHub Release**](https://github.com/Trusteedxyz/agentic-commerce-magento/releases/latest)
   The attached asset is named `trusteed-agentic-commerce-magento-<version>.zip`.
   All published versions are listed on the [Releases page](https://github.com/Trusteedxyz/agentic-commerce-magento/releases).
2. Extract to `app/code/Trusteed/AgenticCommerce/`
3. Run the `bin/magento` commands above from your Magento root

## Configuration

1. Log in to your Magento **Admin Panel**
2. Go to **Trusteed → Configuración** (the setup wizard)
3. Click **Conectar con Trusteed →** and authorize your store in the popup that opens
4. Select the store views you want to expose to AI agents
5. Click **Guardar**

### Advanced settings

Navigate to **Stores → Configuration → Trusteed → Agentic Commerce**:

**API Connection** (`trusteed_general/general`):

| Setting | Description |
|---------|-------------|
| API Base URL | Trusteed backend endpoint, e.g. `https://api.trusteed.xyz` |
| Merchant ID | Your merchant identifier |
| Integration Token | Encrypted. Authenticates this store against the Trusteed API |
| Webhook Secret | Encrypted. Verifies inbound webhook signatures |
| Internal HMAC Secret | Encrypted. Signs internal heartbeat/admin calls (`X-Trusteed-Connection-Id`, `X-Trusteed-Timestamp` and `X-Trusteed-Signature` headers, HMAC-SHA256); provisioned by Trusteed ops |
| Webhook Secret Version | Increment when rotating the webhook secret |
| Connection ID | Issued by Trusteed after the store is connected; identifies this store in webhook delivery |

**Features** (`trusteed_general/features`):

| Setting | Description |
|---------|-------------|
| Enable WebMCP Bridge | Injects the storefront JavaScript bridge. Auto-disabled on Hyvä / PWA Studio themes |
| Enable Phase B (Embedded SPA) | Reserved for a future release. Leave off unless Trusteed support tells you otherwise |

Enforcement behaviour (including the R043 human-in-the-loop gate) is not configured here: it is
driven by the rules you set in **Trusteed → Mis Reglas** and by the signed rule snapshot the backend
serves. Agent tokens are accepted for a maximum age of 330 seconds (plus a 30-second tolerance on
`exp`); this window is fixed in the connector, not a setting.

## Admin pages

After installation a **Trusteed** menu appears in the Magento admin sidebar:

| Page | Route | Description |
|------|-------|-------------|
| Home | `trusteed/dashboard` | Agent session and activity overview |
| How is my store doing? | `trusteed/health` | Connection health and trust score |
| My sales | `trusteed/ventas` | Agent-originated orders and their trust receipts |
| Who I'm selling to | `trusteed/agentes` | Agent identities seen by your store |
| My Rules | `trusteed/reglas` | Business rules applied at checkout |
| Payment Methods | `trusteed/pagos` | Payment rails reported by Trusteed |
| Security | `trusteed/seguridad` | Audit log and anomaly alerts |
| Settings | `trusteed/ajustes` | Module configuration |
| Setup Wizard | `trusteed/setup/wizard` | Setup wizard (connect / reconnect the store) |

Menu labels are sourced in English (`etc/adminhtml/menu.xml`) and translated per-locale via
`i18n/{en_US,es_ES}.csv`, so an English-locale admin now sees this table verbatim and a
Spanish-locale admin sees the Spanish column of that CSV. This was fixed on 2026-08-18: the
XML source strings used to be in Spanish, which broke translation for every locale
(Magento's CSV lookup is an exact match on the source string).

## Uninstallation

```bash
bin/magento module:disable Trusteed_AgenticCommerce
bin/magento setup:upgrade
composer remove trusteed/agentic-commerce-magento
```

To remove database tables:

```bash
bin/magento setup:db-declaration:generate-whitelist --module-name=Trusteed_AgenticCommerce
# Then manually drop: trusteed_webhook_outbox
# And columns on sales_order: trusteed_receipt_uri, trusteed_receipt_status
```

## The agent readiness dashboard

**Can agents find me?** is a page inside your admin panel that answers one
question: when an AI shopping agent visits your store, does it get what you
think it gets?

It never shows a single score. Three columns, never averaged, because they
answer different questions and can legitimately disagree:

| Column | What it is |
| --- | --- |
| **What a third party says** | The verdict of an external scanner, quoted verbatim and never converted to a scale of ours |
| **Does what you say match what you do?** | 16 checks that contrast what your store *advertises* against what it *actually answers*. This is the part no external scanner can do: it needs your credentials |
| **What we have seen** | Real agent traffic in the selected window: which agents arrived, which tools they used, how far they got, and where they failed |

A check that could not run is reported as **not checked**, with the reason. It is
never silently dropped and never counted as a pass.

### What each check looks at

| Check | What it detects |
| --- | --- |
| C1 | You advertise tools your store does not serve |
| C2 | You advertise a checkout protocol whose endpoint does not answer |
| C3 | The catalogue price is not the price charged |
| C4 | Things are advertised as available when they are not |
| C5 | Your return policy says different things depending on where you look |
| C6 | You advertise as available something that is switched off |
| C7 | Rules switched on that cannot act for lack of data |
| C8 | Your rules observe but do not block |
| C9 | The identification method you advertise does not work |
| C10 | An agent can buy any amount without your confirmation |
| C11 | The point of sale is using expired rules |
| C12 | Operations with no signed receipt |
| C13 | Advertised addresses that do not work |
| C14 | Agents are seeing stale data from your store |
| C15 | Identity credentials about to expire |
| C16 | The delivery time you promise is not the one you meet |

Some checks need more than your settings to run, and the page says so instead of
leaving a gap:

- C3, C4, C5 and C14 need your store connected. They compare against your
  real catalogue, and without credentials there is nothing to compare with.
- C16 needs delivered orders. It compares what you promise against what
  you actually met, and that cannot be done without history.
- Nothing to compare this time: for example, C12 has nothing to check until
  an agent has actually completed a purchase, and that is not a failure.

The checks run once a day and the page shows the result **with its date**, so
nobody mistakes yesterday's verdict for today's.

## Security Acknowledgements

We thank **MD Rabbi Hossain** ([LinkedIn](https://www.linkedin.com/in/csrrabbi/) · [X](https://x.com/csrrabbi)) for a responsible disclosure report against our identity provider, `auth.trusteed.xyz`.

The report's central claim is accurate: our OAuth dynamic client registration endpoint (`/oidc/register`, RFC 7591) accepts requests without a credential. That is deliberate — our MCP connectors, including Claude's, self-register through this endpoint before they can authorize at all, and requiring a credential there would break them. The access it enables is consent phishing, a property of any open dynamic-registration flow rather than unauthenticated access, and it does not reach checkout: our payment path requires a verified agent-identity claim that a token obtained this way does not carry.

Investigating the report surfaced something it did not flag: an OAuth scope (`mcp:admin`) was published across our discovery documents and offered on the consent screen, but no code enforced it — a token holding it carried the exact same privileges as `mcp:read`. That scope has been retired platform-wide. The fix lives in our private API and dashboard, not in this module, but we record the credit here as agreed with the reporter.

## Changelog

### 1.3.21

- Security: the "Trusteed" integration no longer receives any `Magento_Sales::*` permission on a real store (the connector only reads catalog, stock and store settings). `bin/magento setup:upgrade` trims an existing integration; its token is not touched.
- Added: when a browser agent signs its navigation with Web Bot Auth but not the final request that places the order, the verified signature is remembered for 30 minutes in the store's server-side session, tied to the same cart. Each order stores a short trace of the signature check in a new `trusteed_browser_signature` column; run `bin/magento setup:upgrade` after updating.
- Security: only a verified signature is remembered, and nothing the browser sends can create it.
- Added: new "Agencies with access" tab in the panel Settings: you see which agencies can view your store's data, when each one last accessed it and its access log. You can confirm a pending access or withdraw it whenever you want.
- Added: "Sales by agent": the sales agents made in the last 30 days, by agent and by channel. It appears when Trusteed has the data.
- Added: a selector for the trust step of your rules for agents, and the option to block or allow a specific agent.
- Changed: rule amounts are shown in the store currency instead of cents, and the "required field" warning appears only when the field is missing.
- Changed: when a figure cannot be measured, the panel says "not measured" instead of showing 0.
- Changed: clearer wording of agent actions in receipts and in the trust-step and agents screens.

### 1.3.20

- Added: in Stores > Settings > Configuration > Trusteed > Agentic Commerce > Store policy pages you can choose the pages where your store publishes its terms, privacy policy and returns and withdrawal information. The module tells Trusteed their addresses. For each one you leave empty, nothing is sent.

The full history of every version is in [CHANGELOG.md](CHANGELOG.md).

## Support

- Support email: support@trusteed.xyz
- GitHub issues: [github.com/Trusteedxyz/agentic-commerce-magento/issues](https://github.com/Trusteedxyz/agentic-commerce-magento/issues)

## License

Open Software License 3.0 (OSL-3.0). See [LICENSE](LICENSE) for full text.
