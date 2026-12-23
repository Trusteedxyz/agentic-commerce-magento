# Installation Guide — Trusteed Agentic Commerce for Magento 2

Version 1.3.25 · Magento Open Source & Adobe Commerce 2.4.7 / 2.4.8 · PHP 8.2+

---

## Table of Contents

1. [System Requirements](#1-system-requirements)
2. [Pre-Installation Checklist](#2-pre-installation-checklist)
3. [Installation via Composer](#3-installation-via-composer)
4. [Manual Installation](#4-manual-installation)
5. [Post-Installation Setup](#5-post-installation-setup)
6. [Connecting to Trusteed](#6-connecting-to-trusteed)
7. [Verifying the Installation](#7-verifying-the-installation)
8. [Cron Configuration](#8-cron-configuration)
9. [Upgrade Instructions](#9-upgrade-instructions)
10. [Uninstallation](#10-uninstallation)
11. [Troubleshooting](#11-troubleshooting)

---

## 1. System Requirements

| Component           | Minimum                             | Recommended |
| ------------------- | ----------------------------------- | ----------- |
| Magento Open Source | 2.4.7                               | 2.4.8       |
| Adobe Commerce      | 2.4.7                               | 2.4.8       |
| PHP                 | 8.2                                 | 8.3         |
| PHP extensions      | `curl`, `json`, `openssl`, `sodium` | same        |
| MySQL / MariaDB     | 8.0 / 10.6                          | MySQL 8.0   |
| Composer            | 2.x                                 | 2.7+        |
| Cron                | Required                            | —           |

> **`ext-sodium` is required, not optional.** It performs the Ed25519 checks behind
> agent token verification and enforcement-snapshot verification. Without it both
> verifications return `indeterminate` — the connector cannot establish agent
> identity, so it never confirms an agent as verified. The module does **not** ship a
> pure-PHP fallback: `paragonie/sodium_compat` is not a declared dependency, so the
> compat branch in the code is never reachable in a normal install. `ext-sodium` is
> bundled and enabled by default in virtually all PHP 8.2+ builds.

---

## 2. Pre-Installation Checklist

Before installing, confirm:

- [ ] You have a Trusteed account at [trusteed.xyz/dashboard](https://trusteed.xyz/dashboard)
- [ ] Magento cron is running (`bin/magento cron:run` completes without errors)
- [ ] Your Magento project can authenticate against `repo.magento.com` (public key / private key), **or** you are installing from the `.zip` manually
- [ ] Magento is in maintenance mode during initial installation on production:
  ```bash
  bin/magento maintenance:enable
  ```
- [ ] A full database backup has been made

---

## 3. Installation via Composer

### 3.1 Confirm your Magento repository authentication

This module is **not** distributed through the Magento Marketplace, so it needs no
Marketplace credentials of its own. You only need `repo.magento.com` authentication
if your Magento project already pulls its own packages from there — which it
normally does:

```bash
composer config http-basic.repo.magento.com <PUBLIC_KEY> <PRIVATE_KEY>
```

### 3.2 Require the package

This package is **not published on Packagist yet**, so Composer must be pointed at the
GitHub repository first. Add the following to the `composer.json` of your Magento
project, merging it with any `repositories` entries you already have:

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/Trusteedxyz/agentic-commerce-magento"
    }
  ]
}
```

Only then will the `require` resolve:

```bash
composer require trusteed/agentic-commerce-magento:^1.2
```

### 3.3 Enable the module

```bash
bin/magento module:enable Trusteed_AgenticCommerce
```

### 3.4 Run setup upgrade

```bash
bin/magento setup:upgrade
```

This creates the `trusteed_webhook_outbox` database table and adds the
`trusteed_receipt_uri`, `trusteed_receipt_status` and `trusteed_browser_signature`
columns to `sales_order`.

### 3.5 Compile dependency injection

```bash
bin/magento setup:di:compile
```

### 3.6 Deploy static content (production only)

```bash
bin/magento setup:static-content:deploy -f
```

### 3.7 Clear caches

```bash
bin/magento cache:flush
bin/magento cache:clean
```

### 3.8 Disable maintenance mode

```bash
bin/magento maintenance:disable
```

---

## 4. Manual Installation

Use this method if you would rather not add a Composer repository entry. Download
the installable `.zip` from the
[latest GitHub Release](https://github.com/Trusteedxyz/agentic-commerce-magento/releases/latest)
— the attached asset is named `trusteed-agentic-commerce-magento-<version>.zip`.

### 4.1 Extract the archive

```bash
unzip trusteed-agentic-commerce-magento-<version>.zip -d /tmp/trusteed-module
```

### 4.2 Copy files into Magento

```bash
mkdir -p <MAGENTO_ROOT>/app/code/Trusteed/AgenticCommerce
cp -r /tmp/trusteed-module/* <MAGENTO_ROOT>/app/code/Trusteed/AgenticCommerce/
```

### 4.3 Continue from step 3.3

Follow steps 3.3 through 3.8 above.

---

## 5. Post-Installation Setup

After installation the **Trusteed** menu appears in the Magento admin sidebar
(below **Stores**).

### 5.1 Open the Setup Wizard

Navigate to **Trusteed → Connect your store** (Setup Wizard).

The wizard presents three sections:

| Section                        | Purpose                                                   |
| ------------------------------ | --------------------------------------------------------- |
| Conecta tu tienda con Trusteed | Store connection — **start here** (see §6)                |
| Checkout Enforcement (CEL)     | Enforcement credentials and fail-mode (see §6.4)          |
| Internal HMAC Secret           | Signs internal heartbeat calls to the Trusteed API (§5.3) |

> **There is nothing to copy by hand to connect the store.** The Merchant ID,
> integration token and webhook secret are filled in by the wizard itself
> during the connection (§6). If you go looking for those fields in the form
> you will not find them — they are hidden on purpose.

### 5.2 Configure Store Views

Under **¿Qué tiendas quieres activar?** select the store views you want to
expose to AI agents. Agents can only browse and purchase in enabled store views.

### 5.3 Internal HMAC Secret (only if Trusteed gave you one)

The HMAC secret signs internal API calls (`X-Internal-Auth` header). **It is not
self-serve and does not appear anywhere in the dashboard**: Trusteed provisions
it and only hands it to the accounts that need it.

If you were not given one, **leave the field empty and carry on** — the install
works without it. If you were, paste it into **Internal HMAC Secret** and click
**Guardar**.

---

## 6. Connecting to Trusteed

Connecting is a popup authorization flow, like "sign in with…". **No credential
is pasted by hand.**

### 6.1 Prerequisite: a Trusteed account

You need an account at [trusteed.xyz](https://trusteed.xyz). Create one before
continuing — the popup in the next step will ask you to sign in.

### 6.2 Click "Conectar con Trusteed →"

In the Setup Wizard (**Trusteed → Connect your store**), click
**Conectar con Trusteed →**. What happens:

1. A popup opens to `trusteed.xyz/connect/magento`.
2. You sign in and authorize this store.
3. The popup closes and hands the wizard a **single-use token** together with
   your Merchant ID.
4. The wizard saves the form, and **your Magento server** exchanges that token
   for the real credentials (Connection ID, webhook secret, embed secret). The
   token is never stored — it only lives for the duration of that exchange.

If your browser blocks popups, allow them for your back-office domain and click
the button again.

### 6.3 Confirm it worked

After saving you will see **"Trusteed configuration saved successfully"**. Under
**Stores → Configuration → Trusteed → Agentic Commerce** the **Connection ID**
field will no longer be empty. That is the reliable indicator that the
connection completed.

> **Do not hand-edit the Integration Token or Webhook Secret** on that screen
> after connecting. The backend keeps its own copy of the secrets issued during
> the exchange; overwriting them locally breaks webhook signatures with no
> warning. To rotate them, click **Conectar con Trusteed →** again.

### 6.4 Enabling checkout enforcement (a separate step)

Connecting the store **does not enable checkout enforcement**. That module needs
two more credentials, provisioned separately by Trusteed:

| Wizard field                | Config path                            |
| --------------------------- | -------------------------------------- |
| Enforcement Installation ID | `trusteed/enforcement/installation_id` |
| Enforcement HMAC Secret     | `trusteed/enforcement/hmac_secret`     |

While the **Installation ID** is empty, `EnforcementClient` lets every checkout
through without evaluating a single rule. That is deliberate — a half-configured
store must not block sales — but it means **you are not protected yet**. The
module keeps an admin notice up until both values are set.

If you want enforcement, ask Trusteed for those two credentials, paste them into
the wizard and save. If you do not need it, you can leave the notice: the rest of
the module works.

---

## 7. Verifying the Installation

### 7.1 Check module status

```bash
bin/magento module:status Trusteed_AgenticCommerce
# Expected: Module is enabled
```

### 7.2 Verify database tables

Magento 2 has no schema-validation command (`doctrine:schema:validate` belongs to
Doctrine, not Magento). Check the objects directly:

```bash
mysql -u <user> -p <dbname> -e "DESCRIBE trusteed_webhook_outbox;"
mysql -u <user> -p <dbname> -e "SHOW COLUMNS FROM sales_order LIKE 'trusteed_%';"
```

### 7.3 Verify the MCP manifest endpoint

```bash
curl -sf https://<YOUR_STORE>/.well-known/mcp.json
# Should return a JSON manifest whose top-level keys include schema_version,
# issuer, merchant_id, store_views, capabilities and signature
```

Or let the module check it for you, including the webserver rewrite:

```bash
bin/magento trusteed:check-webserver
```

The module's frontend routes are `nlweb` (catalog endpoint) and `trusteed` (`/trusteed/webmcp/checkout`, used only by the WebMCP checkout tools). `/.well-known/mcp.json`, `/.well-known/ucp` and `/.well-known/agent-card.json` are served by a dedicated router, not through a frontName.

### 7.4 Check the admin dashboard

Navigate to **Trusteed → Home**. The dashboard should show:

- Green "Your store is connected" banner
- Store ID matching your Trusteed account
- Count of active store views

### 7.5 Verify cron jobs

```bash
bin/magento cron:run --group=default
# In the cron log: look for trusteed_webhook_drain, trusteed_lag_heartbeat, trusteed_report_capabilities and trusteed_report_policy_pages
grep trusteed var/log/cron.log
```

---

## 8. Cron Configuration

The module registers four cron jobs in the `default` group:

| Job                            | Schedule           | Purpose                                                                                     |
| ------------------------------ | ------------------ | ------------------------------------------------------------------------------------------- |
| `trusteed_webhook_drain`       | Every minute       | Delivers pending webhooks from the outbox to the Trusteed API with exponential backoff      |
| `trusteed_lag_heartbeat`       | Every minute       | Reports the age of the oldest pending outbox entry so Trusteed can see delivery delays      |
| `trusteed_report_capabilities` | Hourly (minute 17) | Reports which cart signals this installation sends and keeps the connection marked as alive |
| `trusteed_report_policy_pages` | Daily at 03:41     | Sends the addresses of the policy pages you chose in the configuration                      |

**Cron is required.** Without it, order events (created, shipped, refunded) will
accumulate in the `trusteed_webhook_outbox` table and never be delivered.

Verify Magento cron is scheduled in your server's crontab:

```cron
* * * * * php /var/www/html/bin/magento cron:run 2>&1 | grep -v "^$" >> /var/www/html/var/log/magento.cron.log
```

For Magento Cloud (Adobe Commerce Cloud), cron is managed by the platform and
requires no additional configuration.

---

## 9. Upgrade Instructions

### From a previous 1.x version

```bash
composer update trusteed/agentic-commerce-magento
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

Check the Changelog in this package for any configuration changes required
between versions.

---

## 10. Uninstallation

### 10.1 Disable the module

```bash
bin/magento module:disable Trusteed_AgenticCommerce
bin/magento setup:upgrade
```

### 10.2 Remove the package

```bash
composer remove trusteed/agentic-commerce-magento
```

### 10.3 Remove database objects (optional)

Only do this if you want to permanently remove all data:

```sql
-- Drop outbox table
DROP TABLE IF EXISTS trusteed_webhook_outbox;

-- Remove columns from sales_order
ALTER TABLE sales_order
  DROP COLUMN IF EXISTS trusteed_receipt_uri,
  DROP COLUMN IF EXISTS trusteed_receipt_status,
  DROP COLUMN IF EXISTS trusteed_browser_signature;
```

The product and category attribute `is_agentic_visible` is also left behind; remove it from the admin if you no longer need it.

### 10.4 Clean up configuration

`bin/magento config:delete` does not exist in Magento 2.4, so remove the saved values from the database:

```sql
DELETE FROM core_config_data WHERE path LIKE 'trusteed_general/%' OR path LIKE 'trusteed/%';
```

Then flush the cache:

```bash
bin/magento cache:flush
```

---

## 11. Troubleshooting

### Module is not visible in the admin menu

```bash
bin/magento module:status Trusteed_AgenticCommerce
bin/magento setup:upgrade
bin/magento cache:flush
```

### "Store is not connected" after entering credentials

1. Verify `API Base URL` is `https://api.trusteed.xyz` (HTTPS required)
2. Check that your server can reach the Trusteed API:
   ```bash
   curl -sf https://api.trusteed.xyz/health
   ```
3. Verify the Integration Token is correct (no trailing spaces)
4. Check `var/log/system.log` for `[trusteed]` entries

### Webhook outbox accumulating entries

```bash
# Check outbox depth
mysql -u <user> -p <dbname> -e "SELECT status, COUNT(*) FROM trusteed_webhook_outbox GROUP BY status;"

# Confirm cron is running
bin/magento cron:run --group=default
grep trusteed_webhook var/log/cron.log
```

### `ext-sodium` not available

Install via your package manager:

```bash
# Ubuntu / Debian
sudo apt-get install php8.2-sodium

# CentOS / RHEL
sudo dnf install php-sodium

# After installing, restart PHP-FPM
sudo systemctl restart php8.2-fpm
```

There is no fallback to fall back to: `paragonie/sodium_compat` is not a declared
dependency of this module, so `ext-sodium` must be present. Until it is, agent token
verification and enforcement-snapshot verification both return `indeterminate` and no
agent is ever confirmed as verified. Confirm it is loaded with:

```bash
php -m | grep -i sodium
```

### Orders not appearing in the Trusteed dashboard

Confirm the `sales_order_save_after` observer is registered:

```bash
bin/magento dev:di:info Trusteed\\AgenticCommerce\\Observer\\SalesOrderSaveAfter
```

And check `var/log/system.log` for `[trusteed] outbox enqueue` entries after
placing a test order.
