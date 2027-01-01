# Changelog

All notable changes to the Trusteed Agentic Commerce module for Magento 2 are documented in this file.
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Dates are those of the GitHub release; where a version has no release (1.3.5), the date of its tag is used and says so.

## [1.3.27] - 2027-01-01

Fixes the module's JavaScript, which earlier releases shipped out of date.

**After updating, from the Magento root, delete the module's published files, then deploy (in production mode) and flush the cache. `setup:static-content:deploy -f` alone does not overwrite files already published, so your store would keep serving the old JavaScript.**

```bash
find pub/static var/view_preprocessed -type d -name Trusteed_AgenticCommerce -prune -exec rm -rf {} +
bin/magento setup:static-content:deploy -f
bin/magento cache:flush
```

### Security

- **Check your store if you updated from 1.3.23 or earlier.** If you updated with `setup:upgrade --keep-generated`, or only ran `setup:static-content:deploy -f`, your store may still serve the old WebMCP bridge, which could place orders without buyer confirmation. It only runs when "Enable WebMCP Bridge" is on.
- After updating to 1.3.27, from the Magento root run `find pub/static -name webmcp-bridge.min.js -exec sha256sum {} +`. If any line does **not** start with `78a6601200a9`, it is an old script: replace it with the three commands above.

### Fixed

- The module panel no longer creates global JavaScript variables in the admin page, where they could clash with other scripts and leave the panel blank.
- The module panel is rebuilt: counters say purchases "needed approval" instead of suggesting they are still waiting; "Disconnect" on a payment method is now "Delete saved credentials" and asks for confirmation; the impact view of your rules says that a rule in observation only counts if no earlier rule blocked the purchase.
- WebMCP checkout tools (off by default): they now wait up to 5 seconds for the WebMCP host and register with their names whatever the script load order; if no host appears, the browser console says so. `complete_checkout` still does not place the order.

### Added

- "My sales" and the invited agents list show a "Declared name" column: what the agent says it is called. Trusteed has not verified it.
- The browser tools also pass the abort signal inside each tool, as the newer WebMCP draft expects.

No database change: `setup:upgrade` is not needed coming from 1.3.25 or 1.3.26.

## [1.3.26] - 2026-12-31

### Changed
- Packaging: the Composer archive no longer includes the tests (`Test/`) or the CI configuration (`.github/`). Both stay in the repository.
- Installation instructions for Composer no longer say anything about the package registry; installing from the GitHub repository works as before.
- No change to the module's code or database: `setup:upgrade` is not needed coming from 1.3.25.

## [1.3.25] - 2026-12-23

### Added
- `/.well-known/agent-card.json` is now served by the module. It requests the agent card Trusteed generates for your store (`{api_base}/.well-known/agent-card.json?store=<merchant_id>`), checks that the answer is a JSON object and serves it unchanged, with HTTP 200, `application/json`, `X-Content-Type-Options: nosniff`, `Access-Control-Allow-Origin: *` and `Cache-Control: public, max-age=300`, plus the signature headers (`X-JWS-Signature`, `X-JWS-Kid`, `X-JWS-Signed-At`, `X-Manifest-Hash`) when Trusteed sends them. `/llms.txt` now links to it.
- The card is cached on the server, in the Magento cache, as the UCP profile is: a valid card for 300 seconds, a failure for 60 seconds. The cache key is the API base and the store only, so a query string such as `?x=1` does not bypass it, and the route cannot be used to make your store call the Trusteed API on every request. When the cache is empty, concurrent requests wait up to 2 seconds for one Magento lock and one of them calls Trusteed (two around a change of minute, because the lock name changes then; a failed call never replaces a valid card that another request stored meanwhile) (the UCP profile has no such guard). A request that cannot get the lock and finds nothing cached answers the JSON 404 below with `Cache-Control: no-store` and does not call Trusteed. The lock name changes every minute: with `lock/provider=cache` Magento may keep a lock up to 7200 seconds if the process holding it dies abruptly, and with the per-minute name such a lock can only hold the route back for that minute. One warning is logged per cached failure, not per request.
- The call goes through the same host guard as the UCP route, uses https only, follows no redirects, gives up after 3 seconds to connect and 5 in total, accepts at most 256 KiB, and an incomplete response counts as a failure.
- Failures: a JSON 404 (`{"error":"agent_card_unavailable"}`, also with `nosniff`, CORS and `max-age=60`) if the store does not exist in Trusteed, Trusteed does not answer, answers with an error or sends something that is not a JSON object. If the module is not connected (no `merchant_id`) it does not answer this route and Magento's normal 404 page (HTML) is shown, as with `/llms.txt`.
- The Nginx, Apache and Adobe Commerce Cloud snippets and `docs/setup/magento-webserver.md` list this route where `/.well-known/mcp.json` already was. `bin/magento trusteed:check-webserver` still checks `mcp.json` only.

### Changed
- Comments and placeholder values in a few classes and tests were reworded (`IntegrationTokenProvisioner`, `SpaShell`, `Issue`, `InternalHmacSigner`, `AgentTokenVerifier`). No behaviour change.

### Tests
- The five conformance test classes, which CI excluded, now run in CI. They read the sanitised fixtures of 1.3.24 in `Test/fixtures` through one helper. `docs/test-fixtures.md` now says that a fixture must be sanitised before it is refreshed and what it must not contain; CI runs `bin/check-public-text.sh`, which fails on internal notes, keys, tokens, e-mail addresses, ids, hosting and tunnel domains (per-line exceptions, each with a reason, live in `.public-text-allow`). `docs/test-fixtures.md`, `bin/check-public-text.sh`, `.public-text-allow` and the cache file of PHPUnit are left out of the package.
- Unit suite, read from the log of the final run on PHP 8.2 and 8.3: 882 tests with 3344 assertions on both versions, 2 skipped, `php -l` clean on 188 files. The five conformance classes that CI used to exclude are part of that count.
- The new tests include a real HTTPS transport test: a local TLS server started by the test checks that no redirect is followed, the certificate and its host name are verified, an oversized or truncated answer is rejected, the timeout applies, plain http is never requested and the signature headers are forwarded.

### Measured
- A full `bin/magento setup:di:compile` in production mode (`MAGE_MODE=production`) finished without errors (exit code 0, 42 seconds) in a disposable container started without network (its log shows only the loopback interface and a failed outbound request), with Magento 2.4.7-p4 and PHP 8.3 and this module installed. The generated code includes an interceptor for the new `AgentCard` controller and the DI metadata includes `AgentCardRelay`.
- Run on a demonstration store (Magento 2.4.7-p4, taken from its `magento2-base` package, with PHP 8.3.35, in developer mode) by installing this version over 1.3.24 and then going back to 1.3.24: the card served was identical, byte for byte, to the one the API returns; 30 requests with different query strings while the card was cached made 0 calls to the API; with an empty cache, 10 requests made 1 call; for an unknown store, an API that refuses the connection, an API that accepts the connection and never answers (one connection in five requests) and an API with no route, the answer was the JSON 404 with a single warning logged each time; a store that is not connected answered Magento's normal HTML 404; the card was served again after the failures; and after going back to 1.3.24 the module files were identical to the copy taken before and the nine routes tried returned the same HTTP status as before.
- Not measured: production mode, real traffic, a purchase, Magento 2.4.8 and Adobe Commerce.

### Upgrade
- Coming from 1.3.24: no database change, `setup:upgrade` is not needed. Coming from 1.3.20 or earlier, `setup:upgrade` is still required (see 1.3.23).
- Because a controller class and a relay class are added, in production mode run `bin/magento setup:di:compile`, then `bin/magento cache:flush`; in developer mode delete `generated/code/Trusteed/AgenticCommerce` first.
- This version fixes nothing else.

## [1.3.24] - 2026-12-19

### Security
- The WebMCP bridge script (`webmcp-bridge.min.js`, now bridge 0.2.2) no longer places orders. In 0.2.0 `window.WebMCP.checkout` posted to Magento's `payment-information` endpoint, which creates the order at once with no confirmation by the shopper. `checkout` is now a stub that makes no request and answers `requires_buyer_confirmation` with the store checkout URL, as the WooCommerce and PrestaShop bridges do. The same 0.2.0 script is in 1.3.23 and earlier, but in those versions it was never printed on storefront pages (see Fixed); the checkout method could only be reached through the bridge once it is printed. It only runs when "Enable WebMCP Bridge" is on. Rules still apply to any order placed through Magento's REST API by other means.

### Fixed
- WebMCP checkout controller: from 1.3.6 to 1.3.23, `bin/magento setup:di:compile` failed on every store with the module, whatever the settings, because `Controller/Webmcp/Checkout.php` imported the CSRF interface from a namespace that does not exist (`Magento\Framework\App\Action\CsrfAwareActionInterface`; the real one is `Magento\Framework\App\CsrfAwareActionInterface`). If your store runs in production mode, update to 1.3.24. Measured on Magento 2.4.7 in a throwaway container: a full `setup:di:compile` with 1.3.23 ended with exit code 1 in the class scanner, and with 1.3.24 it completed ("Generated code and dependency injection configuration successfully"). The same import also made `POST /trusteed/webmcp/checkout/` answer HTTP 500 instead of 404, also with "WebMCP checkout tools" switched off (deduced from the code; not checked with a real HTTP request). A test now checks the import.
- The "enforcement not provisioned" admin notice (`EnforcementNotProvisioned`) was never registered for the admin area. It was registered in `etc/di.xml` against a class that does not exist in Magento 2.4.7, and the admin area replaces the global list of messages. It is now registered in `etc/adminhtml/di.xml` against `Magento\Framework\Notification\MessageList`, and tests read both files. It has not been checked on screen in a real admin.
- WebMCP bridge script 0.2.2: `estimateShipping` accepts both the bare address and `{shippingAddress: {...}}` and fails with a clear error, without any request, when `countryId` or `postcode` is missing; `search` results include `type` (the Magento product type, e.g. `SimpleProduct`, `ConfigurableProduct`) and the tool descriptions say that `addToCart` takes simple products only.
- WebMCP bridge: `search` no longer fails with HTTP 401 for guests. It queried `/V1/products`, which needs a Magento ACL permission; it now uses the anonymous GraphQL `products(search:)` query, so GraphQL must be enabled in the store. Prices now carry the store's currency instead of a fixed USD. No permission was opened and no ACL was added.
- The cart the agent builds through the WebMCP bridge is a separate guest cart created over the REST API. It is independent of the cart of the store session shown at `/checkout/`: the shopper must add or review the items in the store before paying. The bridge's `checkout` answer says so.
- The WebMCP bridge was never added to storefront pages (the layout block had no parent container). It is still off by default; switch it on under Trusteed settings. If you had switched "Enable WebMCP Bridge" on in an earlier version (when it did nothing), the bridge starts working after this update: check the setting.
- Docs: the failure-mode description now matches the code (default `enforce`; the setup wizard does not write it and the admin has no field for it; under `observe` only agent orders pass during an outage, and an order that presents an agent token with no rules copy is still blocked).

### Added
- WebMCP bridge: `search`, `addToCart`, `getCart`, `clearCart`, `estimateShipping` and `getPaymentMethods` are now also registered as tools in `window.toolManager` (when the browser exposes it) or `navigator.modelContext`. `checkout` is not registered.
- `/llms.txt` is now served by the module: a short text file with the store name and links to `/.well-known/mcp.json` and `/.well-known/ucp` and to Trusteed's purchase skill (`https://trusteed.xyz/skills/buy-on-trusteed/SKILL.md`), plus a WebMCP line only when the bridge is on. While the store is not connected the module does not answer it, and a physical `pub/llms.txt` takes precedence over the module's. The store name comes from Stores > Configuration > General > Store Information, then the store view name, then the store URL; the response carries `X-Content-Type-Options: nosniff`.

### Changed
- After updating run `bin/magento setup:upgrade && bin/magento setup:di:compile`, then `bin/magento cache:flush`. In production mode also run `bin/magento setup:static-content:deploy -f` before `cache:flush`; without it the old bridge script (0.2.0, which could place orders without buyer confirmation) stays in `pub/static`. In developer mode, also delete `generated/code/Trusteed/AgenticCommerce` first (the generated interceptor of the router changed).

### Known limitations
- WebMCP bridge: products with options (configurable) cannot be added (Magento answers 400); the bridge cart is independent of the store's (see Fixed); `search` needs GraphQL enabled; tools are registered only if the browser exposes `toolManager` or `navigator.modelContext`.
- The Magento bridge is not the common 0.3.x bridge: no network tools and no purchase-guide skill.
- With the store connected, the module's `/llms.txt` covers a CMS page or URL rewrite at that path; a physical `pub/llms.txt` takes precedence (see Added).
- "Switched off automatically" on Hyvä and PWA Studio only writes the default-scope value, on install or when the setup wizard is saved; a `1` saved at website level overrides it.
- Magento's own public REST API (`/V1/guest-carts/…`) exists with or without this module and is not changed by it.

### Correction
- The `/.well-known/ucp` line of 1.3.19 (HTTP 200 from your domain, no redirect) describes the normal case only. The module fetches the UCP profile Trusteed generates for your store and relays it with HTTP 200 (cached 5 minutes; a copy up to 24 hours old is served if Trusteed does not answer). If Trusteed does not answer or does not return a valid profile, and no copy exists, it redirects (302) to Trusteed instead. From 1.3.19 to 1.3.23 it works the same way. The READMEs no longer say that `mcp.json` "tells agents how to reach your store": it publishes the store's identity and capabilities and lists no endpoints yet.

### Documentation
- The German, Spanish and French READMEs now also mention Trusteed's purchase skill in the `/llms.txt` description.
- The feature table in the READMEs no longer says that every order is checked against your rules. It now says what the module does: before Magento creates the order it asks Trusteed to check your rules, and an order a rule blocks is not created.

## [1.3.23] - 2026-12-18

### Documentation
- The user, installation and reference guides (EN and ES) now describe what the module does. They no longer describe a "Trust Receipts" menu, a receipt verifier, a receipt badge on the order page or a "Trusteed" label in the order grid: this module includes none of them. The receipt verifier for Magento is a separate module, planned and not yet published; to check a receipt today, use `@trusteed/verifier` (npm) or `trusteed-verifier` (PyPI).
- Receipts: Trusteed issues one only for purchases completed through its MCP checkout once your protection is activated, not for every order. The only status the module stores is `signed`.
- Payment methods: the page shows the rails Trusteed reports for your store; Trusteed does not charge orders or handle card numbers. x402 payments are in testing (no real money).
- Fixed in the guides: menu names, the five tabs of My sales and the approval flow ("To approve"), the four cron jobs, the `trusteed_browser_signature` column, the `trusteed` frontend route, and the uninstall steps (`bin/magento config:delete` does not exist in Magento).

### Changed
- Texts on the "Security" page (EN and ES) no longer say that every agent order is signed or has a receipt: a signed receipt exists only for purchases completed through Trusteed's MCP checkout once your protection is activated. The same wording was aligned in `ventas.phtml` (not rendered today: the "My sales" screen is the admin panel app) and the claim that receipts are valid as evidence across the EU was removed; a receipt is not a qualified electronic signature or timestamp. The Spanish text "Conoce cómo funciona y para qué sirve" now has its accents.
- The old PDF copies of the guides are no longer included in the Marketplace zip or in the Composer/git archives.

### Fixed
- `etc/db_schema_whitelist.json` now lists the index Magento actually creates for `(status, next_attempt_at, created_at)`, `TRUSTEED_WEBHOOK_OUTBOX_STATUS_NEXT_ATTEMPT_AT_CREATED_AT`. No database change in this version. Coming from 1.3.20 or earlier, run `bin/magento setup:upgrade`. In production mode run `bin/magento setup:static-content:deploy` and `bin/magento cache:flush` so the new panel texts appear.

### Changed (panel)
- In the panel, receipt and signature texts no longer say that every purchase gets a receipt: a receipt is issued when the purchase goes through Trusteed's checkout with protection turned on (purchases that use your store's own payment page have none), and the signature protects the receipt, not the order. x402 and ACP are labelled as in testing, with no real money. Rule descriptions use less jargon.

## [1.3.22] - 2026-12-18

### Changed
- The checkout tools script bundled with the module now registers the tools in `window.toolManager` when the browser exposes it, and in `modelContext` otherwise. Nothing changes if "WebMCP checkout tools" is off.
- No database change in this version. If you are coming from 1.3.20 or earlier, run `bin/magento setup:upgrade` after updating (the permission trimming of the "Trusteed" integration and the order-table column described in 1.3.21 are applied then).

### Changed (panel)
- In the panel, `get_site_map` and `get_page_content` are now labelled as Trusteed documentation ("Look up the Trusteed site map" / "Read a Trusteed page"), not as pages of your store.
- The three checkout tools now declare an `outputSchema` of `{type:"object"}`.

## [1.3.21] - 2026-12-10

### Security
- The "Trusteed" integration no longer receives any `Magento_Sales::*` permission on a real store: the connector only uses catalog, stock and store settings (Magento does not separate read from write in those resources). A store that updates and runs `bin/magento setup:upgrade` has the integration named "Trusteed" trimmed automatically (permissions only: the token and the consumer are not touched); integrations created by hand under another name keep their permissions. Trusteed's own demo store keeps the order permissions through the setting `trusteed_general/features/demo_order_permissions`; set it to 1 BEFORE `setup:upgrade`. If a demo store was updated with it at 0: `bin/magento config:set trusteed_general/features/demo_order_permissions 1`, `bin/magento cache:flush`, then save the Trusteed configuration again in the admin.

### Added
- When a browser agent signs its navigation with Web Bot Auth but not the final request that places the order, the verified signature is now remembered for 30 minutes in your store's server-side session, tied to the same cart. In the `enforce` signature mode the order is then treated as placed by that verified agent; in `observe` mode it only records it.
- Each order now stores a short trace of the signature check (result, whether it came from the order request itself or from an earlier request in the session, and when it was verified) in a new `trusteed_browser_signature` column of the order table. Run `bin/magento setup:upgrade` after updating.

### Security
- Only a verified signature is remembered, a forged one removes it, and nothing the browser sends (cookies, headers, form fields) can create it. Early checks only happen for requests that carry signature headers from a session that already has a cart, at most 10 per session every 10 minutes.

### Added (panel)

- New "Agencies with access" tab in the panel Settings: you see which agencies can view your store's data, when each one last accessed it and its access log. You can confirm a pending access or withdraw it whenever you want.
- "Sales by agent": the sales agents made in the last 30 days, by agent and by channel. It appears when Trusteed has the data.
- A selector for the trust step of your rules for agents, and the option to block or allow a specific agent.

### Changed (panel)

- Rule amounts are shown in the store currency instead of cents, and the "required field" warning appears only when the field is missing.
- When a figure cannot be measured, the panel says "not measured" instead of showing 0.
- Clearer wording of agent actions in receipts and in the trust-step and agents screens.

## [1.3.20] - 2026-11-18

### Added
- In Stores > Settings > Configuration > Trusteed > Agentic Commerce > Store policy pages you can choose the pages where your store publishes its terms, its privacy policy and its returns and withdrawal information. The module tells Trusteed their addresses; for each one you leave empty, nothing is sent.

Limit stated in the release notes: Magento is the integration tested on a real installation; the other three platform integrations were verified only with automated tests.

## [1.3.19] - 2026-11-17

### Changed
- "My rules" describes the two buyer-intent rules precisely: what each one checks, which purchases it applies to and what each action does.
- Agent activity shows three more actions in plain words instead of their technical name.
- `/.well-known/ucp` now answers directly from your own domain with your store's UCP profile (HTTP 200) instead of redirecting to Trusteed, so agents that do not follow redirects can read it too. The profile is cached for 5 minutes and, if Trusteed does not answer, a recent copy is served.

## [1.3.18] - 2026-11-13

### Fixed
- No English left in the Spanish panel: "Receipt detail" now reads "Detalle del recibo", "Order ID" reads "ID de pedido" and the operators block is translated.

## [1.3.17] - 2026-11-13

### Fixed
- The receipt detail panel no longer fills the whole screen. Opening an agent order in "My sales" showed the panel across the full width, underneath Magento's side menu, with the start of every line cut off. It now opens as a side panel on top of the page.

## [1.3.16] - 2026-11-13

### Fixed
- The "Next step" of your score is now a sentence, not a code (the panel showed `milestone.cold_start`); it uses the same wording as the WooCommerce and PrestaShop modules, in your language.
- The connection window opens in the language of your back office. Before, it followed the browser, so an English admin could get a Spanish window.

## [1.3.15] - 2026-11-13

### Fixed
- The confidence label and the score now show the same cap. The panel said "70 out of 70" with "New store (cap 65)" underneath, because the label wrote its own fixed number. The label now takes the cap from the score itself, and it is translated in Spanish.

## [1.3.14] - 2026-11-13

### Fixed
- "Catalog published" can now turn green. The card on "How is my store doing?" read a "last built" mark that nothing ever wrote, so it said "Not generated yet" even with the manifest signed and served. The module now records when the catalog manifest was last built and signed.
- Your store's score now loads. The card stayed on "Preparing your score..." because the module asked for it with Magento's own integration token, which Trusteed does not accept. It now uses the same per-connection token as the WooCommerce and PrestaShop modules.

## [1.3.13] - 2026-11-13

### Added
- "Activate my protection": Home shows a button to activate your trust seal (the key Trusteed signs your sales with). It is an explicit step you take; nothing activates it for you. The Security page now says whether your orders are signed according to the real state, instead of always claiming it.
- Catalog publishing and the delay heartbeat work without a secret you cannot get. The module signs its internal calls with a key derived from your own connection; the old "Internal HMAC Secret" field is gone from the setup page (a stored one still works as a fallback).

### Changed
- The setup page is tidier (no blank gap), the support window and the page titles are translated, and "Trust Receipts" is written the same in English and Spanish. Lines of text that overlapped in "Who I sell to" and "My rules" no longer do.

### Fixed
- A clean install now stays connected. After connecting a store with no previous data, the module did not keep the integration token it had just created, so Home and the whole panel said "You have not connected your store yet" and the delivery queue could not sign in. It is now saved when you connect.

## [1.3.12] - 2026-11-13

### Fixed
- Orders now reach Trusteed. Three problems kept every order stuck in the module's delivery queue: the queue worker failed on a query that MariaDB and MySQL reject, the order event carried an empty agent field that Trusteed refused, and its date was not in the format Trusteed expects. Each order now moves from "pending" to "delivered".

## [1.3.11] - 2026-11-13

### Added
- The module now sets up checkout protection by itself. When you connect your store, it asks Trusteed for the protection ID and key and saves them. Before, the setup asked you to paste both by hand.

### Changed
- The setup page speaks plainly ("Extra security key (optional)", "Checkout protection", "Protection ID", "Connect your store") instead of internal terms, and no longer mixes English and Spanish. Spanish translation included.

## [1.3.10] - 2026-11-13

### Fixed
- The Trusteed screens in the Magento admin load again. Every page (Home, My sales, My rules, Settings...) showed "We can't connect to Trusteed right now": the module asked Trusteed for its panel access token without saying which connection it belongs to. It now sends the connection id.

## [1.3.9] - 2026-11-13

### Added
- The "Trusteed" integration also gets the permissions to invoice an order and add a comment to it, which Trusteed's demo purchases use to leave a paid order in your store.

### Fixed
- After connecting, the module now stores the id of your Trusteed store (not your merchant account) as `merchant_id`. With the account id, the checkout rules and the rule snapshot answered "403 cross_merchant_access_denied" and agent checkouts were evaluated as if the rules service were down.

## [1.3.8] - 2026-11-13

### Added
- The module creates the "Trusteed" integration in Magento with only the permissions the connector reads (catalog, stock, store settings, orders) and enables integration tokens as Bearer tokens. Before, you had to create it by hand in System > Integrations.

### Changed
- If Trusteed refuses the connection, the panel says why (expired code, URL already linked to another account, invalid URL) instead of a generic error.

### Fixed
- "Connect with Trusteed" now completes the connection. Four things stopped it: the form posted to a URL that does not exist (404), the optional "Internal HMAC Secret" was mandatory, the code exchange called a route without the `/api/v1` prefix and left out the store URL, store id and integration token the API requires, and the browser dropped the pop-up's link to the store so the code never arrived (fixed on the Trusteed side).

## [1.3.7] - 2026-11-12

### Added
- The agent-readiness panel names the new "merchant decision" probe result ("Your choice" / "Decisión tuya") instead of showing it as an unrecognised state.

### Fixed
- The "Client types" labels in the Spanish panel read "Tipos de Client" (a mixed-language leftover); they now say "Tipos de cliente".
- The "ChatGPT / OpenAI" client type description in the Spanish panel read as if a word was missing; it now says "los GPT creados con ChatGPT y Codex".

## [1.3.6] - 2026-11-03

### Added
- A browser agent that checks out in your store is now recognised by its Web Bot Auth signature, and the checkout exposes WebMCP tools that mark the order as placed by an agent. The signature mode is a new setting (off by default).

### Changed
- When an agent checkout is blocked, the agent always receives the reason, naming the limit, category or product that caused it and, for order limits, the rule, the cap and the order value.

### Fixed
- Rules R034, R022 and R014 now reach every checkout surface, including the offline safety valve.
- The Pending approvals panel no longer brings back a purchase that was already decided and shows the products of the cart; approving or rejecting leaves a confirmation message.

### Security
- An agent token without a `merchantId` claim is now rejected, as in the PrestaShop and Odoo integrations. Conforming agents always send it.

## [1.3.5] - 2026-10-13

Tag only: no GitHub release was created for this version (the date is that of the tag's commit). Notes below are from the project README.

### Added
- `/.well-known/ucp` now answers on the storefront. It redirects to the UCP profile generated for your store, so agents that look for it on your domain find it. If the store is not connected yet it returns 404 instead of a broken redirect.
- The module reports its capabilities to the platform every hour, not only on install and upgrade, so a healthy store with little traffic no longer drifts into looking inactive.

### Changed
- Signed rule snapshots and the keys that verify them are checked more strictly (size cap, expiry, header checks, cached key lookups). For an agent checkout, a snapshot with an invalid signature now blocks in every failure mode, and a missing or unreadable one follows the failure mode you configured.
- A human checkout is never blocked by an outage on Trusteed's side (network error, timeout, unreadable answer). Only your own rules that apply to everyone can block it. Your failure mode applies to agent checkouts only.
- When an agent's history cannot be read, the configured policy for that case applies, rather than the missing value being read as zero.
- The admin menu now has seven entries in the same order as the other platforms. Security and Agent Readiness are no longer in the menu but are still reachable by URL and from links inside the panel.
- Uninstalling the module with `bin/magento module:uninstall` now tells the platform, so the store stops being listed in the public directory. Deleting the files by hand cannot send that notice.

### Fixed
- The admin controller directory for Agent Readiness is now named `Agentreadiness`, matching its route and layout handle.
- A DID that is only declared (not verified) travels as an anonymous agent, never as the agent id (monorepo commit of 2026-09-30, "Magento 1.3.5").

## [1.3.4] - 2026-09-09

### Added
- An admin notice now appears when checkout enforcement is silently off because the store has not finished connecting yet (no installation ID). Previously the assistant answered "configuration saved successfully" while no rule was evaluated on any checkout.
- The guide now warns not to edit the Webhook Secret by hand after connecting: it breaks webhook signatures without any error.

### Fixed
- The connection guide (English and Spanish) sent merchants to a settings screen that does not exist (Dashboard > Settings > Integrations > Magento) to copy the Merchant ID, Integration Token and Webhook Secret by hand. The real flow is a one-time popup token exchanged for the final credentials automatically; both guides now describe it.

## [1.3.3] - 2026-09-03

### Added
- A check that could not run now says why in one of four groups (nothing to do, needs configuration, waiting for data, or one of our own checks failed) instead of one flat list of unexplained grays.
- The panel now shows which Trusteed server answered your request, as a short opaque label. It never reveals a hostname or service name.

## [1.3.2] - 2026-08-29

### Added
- Settings now lets you choose which tools your store serves to agents. If you never saved a list, the panel tells you that what you serve is the basic set the platform ships with, not a choice of yours.
- A button to re-run the readiness check without waiting for the daily sweep; the panel remembers what changed since the previous run.

### Changed
- Trusteed's own outages no longer count as your store's mismatches. The panel keeps them separate, because there is nothing you can do about them.

## [1.3.1] - 2026-08-29

### Added
- Every finding carries a link to where it is fixed, and the merchant's own claims (the delivery promise and the rest) appear with the backing each one has.

### Changed
- A store with no run yet reads as "checking" instead of "checked once a day": opening the panel already triggers the first run in the background.

### Fixed
- The agent readiness page shipped without its stylesheet, so the panel rendered unstyled.
- The panel could show its shell in one language and the diagnosis in another. The resolved language now travels with the texts instead of being detected twice.

## [1.3.0] - 2026-08-27

### Added
- Agent readiness dashboard ("Can agents find me?") in the admin panel. It contrasts what your store advertises against what it actually answers, in 16 checks, and shows all sixteen, not only the ones that fail. A check that could not run says why (store not connected, no delivered orders yet, nothing to compare this time).
- The README documents the dashboard and each check in English, Spanish, German and French.

### Fixed
- The diagnosis was written in Spanish inside the API and shown verbatim. The checks now emit language-neutral codes and the text is composed when served, in the language you are using.
- Check C1 ("you advertise tools your store does not serve") counted the full public catalogue as served when no tool list was configured, reporting 46 of 48 answering when the server actually serves 12.
- Check C6 ("you advertise as available something that is switched off") reported a capability as off whenever its flag was unset, even for flags that are on by default, a false alarm on every store.

## [1.2.1] - 2026-08-17

### Fixed
- `bin/magento trusteed:check-webserver` always reported `FAIL`, even against a correctly served manifest: it required a top-level `mcpVersion` key that the manifest has never had (the version key is `schema_version`).
- The admin panel bundle (`view/adminhtml/web/js/admin-spa.js`) shipped unminified (869 KB / 25,064 lines instead of 490 KB / 41 lines). Rebuilt from source.
- Rule R047 (minimum contribution amount) had no form field in the admin panel; its parameters could only be set via the API. Displaying a merchant category name also printed the anti-injection delimiters around it; they are now stripped for display.
- Documentation: the README advertised two configuration fields that do not exist and omitted seven that do, gave the agent-token window as 300 seconds instead of 330, listed six admin pages under invented names (there are nine), pointed at a host that does not resolve for receipts, and promised x402 and peer-to-peer capabilities the module does not implement.
- Documentation: `USER_GUIDE.md` / `USER_GUIDE_ES.md` described five of the six rows of the rule-configuration table with the wrong rule (R007 and R005 swapped) and made two false claims (locally evaluated rules, a non-existent catalog-visibility attribute). Corrected against the real rule definitions; R030, R032, R035 and R042 added.

## [1.2.0] - 2026-07-30

### Added
- The connector reports which cart signals this installation can project (`POST /api/v1/enforcement/capabilities`, HMAC-signed, sent once per capability-set version), so the panel can warn when a rule whose signal never arrives is switched on.

### Fixed
- Trust scores with a decimal (for example 81.4) were displayed as "no score" because the Health tab parsed the score with `is_int()`. They are now normalised and shown with the decimal intact.
- Rule R036 (max line-item value) read its cap from `maxCents`; the canonical parameter is `maxCentsPerLine`, so the rule could never fire.

### Security
- The agent token verifier treated `exp`, `iat` and `nonce` as optional, so a token that omitted a claim skipped expiry and max-age checks. All three claims are now mandatory (`nonce` 16-64 characters).
- The enforcement snapshot's signed freshness window (`validUntil`) was ignored, so an expired snapshot was applied as if current. An expired snapshot is now treated as absent and the merchant's fallback policy applies.

## [1.1.1] - 2026-07-23

### Fixed
- The "My Sales" page mounted a static placeholder that never reached the actual TrustReceipt list. It now mounts the real admin SPA in the "Mis Ventas" section, as Rules and Agents do. Admin SPA bundle rebuilt.

## [1.1.0] - 2026-07-12

### Added
- Offline safety-valve evaluator (`OfflineSafetyValveEvaluator`): when the remote rules-evaluation API is unreachable, the module enforces the same universal merchant rules locally instead of only falling back to a blanket allow/block policy.

### Fixed
- Checkout enforcement was skipped entirely for organic (non-agent) checkouts: merchant rules such as maximum order amount, blocked countries and business-hours restrictions only ran when an agent DID was present. They now apply to every checkout.
- The support "Send diagnostics" endpoint called the wrong backend path.

### Security
- The enforcement snapshot fetched from the Trusteed backend is now cryptographically verified (Ed25519 signature check against the published JWKS) before it is trusted.
- `EnforcementClient` no longer fabricates a placeholder `dev-bypass` signature when the HMAC secret is not yet configured; requests now fail safely open (`ALLOW`) with a distinct log line.

## [1.0.0] - 2026-06-29

Release published 2026-06-29; the project README dates this version 2026-06-18.

### Added
- Initial release: installable Magento 2 module.
- MCP manifest endpoint.
- Webhook outbox with retry/backoff.
- Agent token verification (Ed25519).
- Human-in-the-loop (HITL) enforcement gate.
- Admin SPA dashboard.
