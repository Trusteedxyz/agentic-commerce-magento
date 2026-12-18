**English** | [Español](README.es.md) | [Français](README.fr.md) | [Deutsch](README.de.md)

# Trusteed Agentic Commerce for Magento 2

[![CI](https://github.com/Trusteedxyz/agentic-commerce-magento/actions/workflows/ci.yml/badge.svg)](https://github.com/Trusteedxyz/agentic-commerce-magento/actions/workflows/ci.yml)

Check your store first: <https://trusteed.xyz/en/audit> · Agencies and integrators: <https://trusteed.xyz/en/partners>

AI shopping agents can now find products and place orders on behalf of people. This module lets you decide what an agent may do in your store, and gives you signed proof of what it did.

- **You set the limits.** Order caps, countries, categories and products agents may not buy, business hours, which agents you allow or block, and purchases that wait for your approval.
- **You keep the proof.** When an agent completes a purchase through Trusteed's MCP checkout in a store with protection activated, Trusteed issues a signed receipt for it. If the content is changed afterwards, the signature check fails.
- **You see what agents do.** Which agents came, what your rules decided and what they bought.

Trusteed never handles your money or card numbers. The module does not process payments: your Magento checkout and payment methods stay as they are. Trusteed does not verify the identity or age of shoppers or of the people behind agents.

**Status:** the Magento integration is part of Trusteed's founding merchants program, with free guided onboarding ("With support"). We set it up with you.

## What is in the module

### Control

| Feature | Where | Notes |
|---------|-------|-------|
| **Business rules at checkout.** Before Magento creates the order, the module asks Trusteed to check your rules; an order a rule blocks is not created. | Trusteed → My rules | You choose which rules are on |
| **Approval before payment.** A rule can pause an agent's purchase until you approve or reject it. | Trusteed → My sales → To approve | Applies once you switch the rule on |
| **How far agents can go.** Pick a step: *Quote without charging*, *Purchase with approval* or *Delegated purchase*. You can go back at any time; your limits are kept. | Trusteed → My rules | The panel marks each step Available, With support or Planned |
| **Allow or block specific agents**, and turn guest purchases on or off. | Trusteed → My rules / Agents | |
| **What agents can see.** Products and categories have a *Visible to Agents* setting. | Catalog → product or category | Visible by default |
| **Which tools your store serves to agents.** | Trusteed → Settings | Basic set until you save a list |

A Trusteed outage does not block your human shoppers. If our service does not answer, the store-wide rules that apply to everyone (order cap, countries, business hours and similar) still run inside Magento, based on the last verified rule snapshot. Agent purchases are stopped by default in that case.

### Proof

| Feature | Where |
|---------|-------|
| **Activate my protection.** Creates the key Trusteed uses to sign your store's receipts. Nothing activates it for you. | Trusteed → Home |
| **Signed receipts** for purchases agents complete through Trusteed's MCP checkout: listed with their status, readable field by field, downloadable as a ZIP. | Trusteed → My sales → AI Sales |
| **Check a receipt yourself.** Trusteed's open-source verifiers check a receipt offline: `@trusteed/verifier` (npm) and `trusteed-verifier` (PyPI). | Outside Magento |
| **Audit log** of agent activity and security changes. | Trusteed → My sales → Audit |

A receipt is a signed record of what happened and of what your rules decided. On its own it does not prove payment or who is right in a dispute, and it is not a qualified electronic signature or timestamp. Other purchase routes (ACP REST, WebMCP, browser payment) are measured separately.

### Visibility

- **Trust:** your store's trust score and the next step to improve it.
- **Can AI agents buy here?** (tab inside Trust): what an outside scanner says, whether what your store advertises matches what it actually answers, and which agents have visited. Three separate columns, never one averaged number; a check that could not run says so and gives the reason.
- **Sales by agent** (panel name): confirmed agent orders in the last 30 days, by agent and by channel.
- **Agencies with access** (Settings): which agency can see your store's data, when it last did, and a button to confirm or withdraw that access.
- **Payment methods:** the payment rails Trusteed reports for your store. Digital-currency payments over x402 are in testing (no real money).

### Discovery

Once connected, your store publishes on its own domain:

- `/.well-known/mcp.json`: a signed manifest that tells agents how to reach your store (it is a discovery document, not the MCP endpoint itself).
- `/.well-known/ucp`: your store's UCP profile.
- `/nlweb/products`: your agent-visible catalogue as structured data.

### Optional, for browser agents

In **Stores → Configuration → Trusteed → Agentic Commerce → Features**:

| Setting | What it does | Default |
|---------|--------------|---------|
| Browser agent signature (Web Bot Auth) | Verifies the signature of browser agents (RFC 9421). *Observe* verifies and logs; *Enforce* also treats the order as placed by that verified agent. | Observe |
| WebMCP checkout tools | Lets a browser agent read and fill in the checkout. It never places the order: the shopper confirms. | Off |
| Enable WebMCP Bridge | Adds the storefront bridge script. Switched off automatically on Hyvä and PWA Studio themes. | Off |

## Video guide

[![Video guide: installing and setting up Trusteed for Magento 2](https://img.youtube.com/vi/VoVc5h3S7PU/maxresdefault.jpg)](https://youtu.be/VoVc5h3S7PU)

**[Watch the screencast](https://youtu.be/VoVc5h3S7PU)**: installation and configuration of module 1.3.16, about 6 minutes. Some menu names have changed since; follow the steps below.

## Documentation

The guides below were written for 1.2; some menu names differ.

- [Installation Guide](docs/INSTALLATION_GUIDE.md) ([ES](docs/INSTALLATION_GUIDE_ES.md)): requirements, install, connect, verify, troubleshoot.
- [User Guide](docs/USER_GUIDE.md) ([ES](docs/USER_GUIDE_ES.md)): day-to-day use of the admin panel and business rules.
- [Reference Manual](docs/REFERENCE_MANUAL.md) ([ES](docs/REFERENCE_MANUAL_ES.md)): endpoints, config paths, CLI commands, data model.
- [CHANGELOG.md](CHANGELOG.md): what changed in each version.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.7 or later (as declared by the module)
- PHP 8.2 or later (the installation guide lists PHP 8.2 and 8.3 with Magento 2.4.7 and 2.4.8)
- PHP extensions `curl`, `json`, `openssl` and `sodium`
- The Magento cron running: orders are delivered to Trusteed from a queue every minute
- A Trusteed account, created when you connect the store

## Installation

### Via Composer (from GitHub, no Packagist listing yet)

This package is **not published on Packagist yet**, so Composer cannot resolve it by name alone. First add the repository to the `composer.json` of your Magento project:

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/Trusteedxyz/agentic-commerce-magento" }
  ]
}
```

Then install it:

```bash
composer require trusteed/agentic-commerce-magento:^1.3
bin/magento module:enable Trusteed_AgenticCommerce
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

### Manual upload

1. **Download the installable `.zip`** from the [**⬇ latest GitHub Release**](https://github.com/Trusteedxyz/agentic-commerce-magento/releases/latest). The attached asset is named `trusteed-agentic-commerce-magento-<version>.zip`. All published versions are listed on the [Releases page](https://github.com/Trusteedxyz/agentic-commerce-magento/releases).
2. Extract to `app/code/Trusteed/AgenticCommerce/`
3. Run the `bin/magento` commands above from your Magento root

## Updating

```bash
composer update trusteed/agentic-commerce-magento
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

**Coming from 1.3.20 or earlier, `bin/magento setup:upgrade` is required.** It adds a column to the order table and trims the permissions of the "Trusteed" integration (catalogue, stock and store settings only; its token is not touched).

## Connect your store

1. In the Magento admin, open **Trusteed → Connect your store**.
2. Click **Connect with Trusteed →** and authorize your store in the popup that opens.
3. Select the store views you want to expose to AI agents and click **Save Configuration**.
4. Go to **Trusteed → Home** and click **Activate my protection**. Without this step there is no key to sign your receipts.
5. Optional: in **Stores → Configuration → Trusteed → Agentic Commerce → Store policy pages**, choose your terms, privacy and returns pages. Trusteed receives only the address of each page you choose.
6. Open **Trusteed → My rules** and switch on the rules you want.

If the connection did not finish, the admin shows a notice: your rules are not being applied until it does.

### Advanced settings

**Stores → Configuration → Trusteed → Agentic Commerce → API Connection** holds the connection data the module fills in when you connect: API base URL, merchant ID, integration token and webhook secret (both encrypted), webhook secret version and connection ID. There is also an optional "Legacy internal key": it is not needed, because the module signs its internal calls with a key derived from your connection; it is kept only as a fallback for stores that already had one. Leave "Enable Phase B" off; it is reserved.

The module accepts an agent token for at most 300 seconds from its issue time; a 30-second margin absorbs clock differences on the expiry and issue times. Each token can be used only once. This window is fixed in the connector; it is not a setting.

## Admin pages

After installation a **Trusteed** menu appears in the Magento admin sidebar:

| Page | Description |
|------|-------------|
| Home | Overview of agent activity, and the **Activate my protection** button |
| My sales | Orders, signed receipts (AI Sales), keys, audit log and purchases waiting for approval |
| Agents | Agents seen by your store and guest purchases |
| My rules | Business rules applied at checkout and how far agents can go |
| Payment methods | Payment rails reported by Trusteed |
| Trust | Trust score, next step, and the **Can AI agents buy here?** tab |
| Settings | Tools your store serves, agencies with access, checkout and WebMCP |
| Connect your store | Connect or reconnect the store |

## What the module sends to Trusteed

- At every checkout, before Magento creates the order (shoppers and agents): cart total and currency, lines (product ID, SKU, quantity, unit price), categories, coupon codes, billing and shipping country, payment method code and stock level, so your rules can decide. No name, email or street address.
- Order status changes (order number, total, status and state; for agent orders, the agent and channel). The customer's email is not sent.
- Shipments and refunds.
- Failed payments and rejected coupon codes, for the abuse rules. Card numbers are not sent.
- The addresses of the policy pages you choose, if any.
- A heartbeat that reports the order queue delay, and an hourly report of which cart signals your installation provides.
- Through the "Trusteed" integration you authorize, Trusteed reads your catalogue, stock and store settings.
- A notice when the module is installed (Magento and module versions) or uninstalled, and the support messages you send from the panel.

## Command line

| Command | What it does |
|---------|--------------|
| `bin/magento trusteed:check-webserver` | Checks that your web server serves `/.well-known/mcp.json` correctly |
| `bin/magento trusteed:webhook:status` | Shows the order delivery queue |

## Uninstallation

```bash
bin/magento module:uninstall Trusteed_AgenticCommerce
```

This also tells Trusteed, so your store is removed from the public directory. Also delete the "Trusteed" integration in System → Integrations to revoke its access. Deleting the files by hand, or `module:disable` plus `composer remove`, cannot send that notice.

To remove the module's data as well, drop the table `trusteed_webhook_outbox`, the columns `trusteed_receipt_uri`, `trusteed_receipt_status` and `trusteed_browser_signature` of `sales_order`, and the product and category attribute `is_agentic_visible`.

## Can AI agents buy here?

This tab inside **Trust** answers one question: when an AI shopping agent visits your store, does it get what you think it gets? It never shows a single score. Three columns, never averaged, because they answer different questions and can legitimately disagree:

| Column | What it is |
|--------|------------|
| **What others say** | The verdict of an external scanner, quoted verbatim and never converted to a scale of ours |
| **What you promise vs. what you do** | Checks that contrast what your store *advertises* with what it *actually answers*. This is the part no external scanner can do: it needs your store connected |
| **What we've seen** | Real agent traffic in the selected window: which agents arrived, which tools they used, how far they got, and where they failed |

A check that could not run is reported as **not checked**, with the reason. It is never silently dropped and never counted as a pass. Some checks need your store connected, or delivered orders, or an agent purchase that has already happened; the page says so instead of leaving a gap. External analysis is requested once a day, and each result shows its date. The detail of each check is in the [User Guide](docs/USER_GUIDE.md).

## Security Acknowledgements

We thank **MD Rabbi Hossain** ([LinkedIn](https://www.linkedin.com/in/csrrabbi/) · [X](https://x.com/csrrabbi)) for a responsible disclosure report against our identity provider, `auth.trusteed.xyz`.

The report's central claim is accurate: our OAuth dynamic client registration endpoint (`/oidc/register`, RFC 7591) accepts requests without a credential. That is deliberate — our MCP connectors, including Claude's, self-register through this endpoint before they can authorize at all, and requiring a credential there would break them. The access it enables is consent phishing, a property of any open dynamic-registration flow rather than unauthenticated access, and it does not reach checkout: our payment path requires a verified agent-identity claim that a token obtained this way does not carry.

Investigating the report surfaced something it did not flag: an OAuth scope (`mcp:admin`) was published across our discovery documents and offered on the consent screen, but no code enforced it — a token holding it carried the exact same privileges as `mcp:read`. That scope has been retired platform-wide. The fix lives in our private API and dashboard, not in this module, but we record the credit here as agreed with the reporter.

## Changelog

### 1.3.23

- Documentation: the user, installation and reference guides (EN and ES) now describe what the module does. They no longer describe a "Trust Receipts" menu, a receipt verifier or a receipt badge on the order page: this module includes none of them. Receipts exist only for purchases completed through Trusteed's MCP checkout once your protection is activated, and x402 payments are in testing (no real money).
- Fixed: `etc/db_schema_whitelist.json` lists the index Magento actually creates for `(status, next_attempt_at, created_at)`.
- No database change in this version. Coming from 1.3.20 or earlier, run `bin/magento setup:upgrade`. In production mode run `bin/magento setup:static-content:deploy` and `bin/magento cache:flush` so the new panel texts appear.

### 1.3.22

- Changed: the checkout tools script bundled with the module now registers the tools in `window.toolManager` when the browser exposes it, and in `modelContext` otherwise. Nothing changes if "WebMCP checkout tools" is off.
- No database change in this version. Coming from 1.3.20 or earlier: run `bin/magento setup:upgrade` after updating.
- Changed (panel): `get_site_map` and `get_page_content` are now labelled as Trusteed documentation ("Look up the Trusteed site map" / "Read a Trusteed page"), not as pages of your store. The three checkout tools now declare an `outputSchema` of `{type:"object"}`.

### 1.3.21

- Security: the "Trusteed" integration no longer receives any `Magento_Sales::*` permission on a real store (the connector only reads catalog, stock and store settings). `bin/magento setup:upgrade` trims an existing integration; its token is not touched.
- Added: when a browser agent signs its navigation with Web Bot Auth but not the final request that places the order, the verified signature is remembered for 30 minutes in the store's server-side session, tied to the same cart. Each order stores a short trace of the signature check in a new `trusteed_browser_signature` column; run `bin/magento setup:upgrade` after updating.
- Security: only a verified signature is remembered, and nothing the browser sends can create it.
- Added: new "Agencies with access" tab in the panel Settings: you see which agencies can view your store's data, when each one last accessed it and its access log. You can confirm a pending access or withdraw it whenever you want.
- Added: "Sales by agent": confirmed agent orders in the last 30 days, by agent and by channel. It appears when Trusteed has the data.
- Added: a selector for the trust step of your rules for agents, and the option to block or allow a specific agent.
- Changed: rule amounts are shown in the store currency instead of cents, and the "required field" warning appears only when the field is missing.
- Changed: when a figure cannot be measured, the panel says "not measured" instead of showing 0.
- Changed: clearer wording of agent actions in receipts and in the trust-step and agents screens.

### 1.3.20

- Added: in Stores > Settings > Configuration > Trusteed > Agentic Commerce > Store policy pages you can choose the pages where your store publishes its terms, privacy policy and returns and withdrawal information. The module tells Trusteed their addresses. For each one you leave empty, nothing is sent.

The full history of every version is in [CHANGELOG.md](CHANGELOG.md).


## Support

- Email: support@trusteed.xyz
- The support button inside the Trusteed panel
- GitHub issues: [github.com/Trusteedxyz/agentic-commerce-magento/issues](https://github.com/Trusteedxyz/agentic-commerce-magento/issues)

## License

Open Software License 3.0 (OSL-3.0). See [LICENSE](LICENSE) for full text.
