[English](README.md) | [Español](README.es.md) | [Français](README.fr.md) | **Deutsch**

# Trusteed Agentic Commerce für Magento 2

KI-Agenten sind eine neue Art von Online-Käufern. Mit Trusteed, dem Netzwerk, das Unternehmen und Agenten verbindet, können sie zu Ihren Bedingungen in Ihrem Shop einkaufen.

- Legen Sie Ihre Geschäftsregeln fest: wer kaufen darf, bis zu welchem Betrag, welche Kategorien Sie Agenten nicht anbieten, Preisgrenzen, Lagerbestände, die Sie vor betrügerischen Agenten schützen, und mehr.
- Erhalten Sie signierte Belege. Jeder Kauf, den ein Agent per MCP über Trusteed tätigt, erzeugt einen kryptografisch signierten, überprüfbaren Beleg, in dem jede spätere Änderung seines Inhalts erkannt wird. Er hält fest, was der Agent getan hat; für sich allein ist er keine qualifizierte elektronische Signatur und kein qualifizierter Zeitstempel, sodass er kein fertiger Streitfallnachweis für eine Bank oder ein Gericht ist.
- Sehen Sie, was Agenten tun: wie viel sie ausgeben, was sie kaufen und wie oft.
- Sperren Sie Agenten, die gefährlich wirken oder Probleme verursachen.
- Nehmen Sie Agentenzahlungen in digitalen Währungen an. Das Trusteed-Netzwerk begleicht sie über das x402-Protokoll. Dieses Modul verarbeitet diese Zahlungen nicht selbst, Ihr Magento-Checkout bleibt also so, wie er heute ist. Die Zahlungswege werden auf der Trusteed-Seite konfiguriert und an das Admin-Panel zurückgemeldet.
- Lassen Sie Agenten über das Trusteed-Netzwerk in Ihrem Shop einkaufen. Es führt Identität, Regeln und, bei Käufen, die Agenten per MCP tätigen, den Beleg mit. Die Zahlung läuft weiterhin über Ihre bestehenden Magento-Zahlungsarten.

## Screenshots

| Dashboard | Agentenverkäufe | Geschäftsregeln |
|-----------|------------|----------------|
| ![Dashboard](docs/screenshots/screenshot-02-dashboard.png) | ![Sales](docs/screenshots/screenshot-04-ventas.png) | ![Rules](docs/screenshots/screenshot-05-rules.png) |

| Agenten | Regeln & Schalter | Trust Receipts |
|--------|----------------|----------------|
| ![Agents](docs/screenshots/screenshot-06-agentes.png) | ![Rules Detail](docs/screenshots/screenshot-07-rules-detail.png) | ![Trust Receipts](docs/screenshots/screenshot-08-trust-receipts.png) |

| Einrichtungsassistent | Konfiguration des Assistenten |
|-------------|-------------|
| ![Setup](docs/screenshots/screenshot-01-setup-wizard.png) | ![Config](docs/screenshots/screenshot-03-setup-wizard-config.png) |

| KI-Verkäufe: Liste automatisierter Belege |
|------------------------------------------------|
| ![Belegliste](docs/screenshots/screenshot-09-receipts-list.png) |

Jede Bestellung, die ein Agent per MCP über Trusteed aufgibt, erzeugt einen signierten Trust Receipt, aufgeführt unter **Trusteed → Mis ventas → Recibos de venta** mit Verifizierungsstatus und Beleg-URI. Aus der Liste können Sie die Detailansicht eines Belegs öffnen, um seine Felder zu lesen und den rohen JWS zu kopieren. Für die eigenständige öffentliche Prüfung eines beliebigen JWS gibt es bislang keinen eigenen Endpunkt. Andere Kaufwege (ACP REST, WebMCP, Browser-Zahlung) werden separat gemessen. Die gemessene Abdeckung wird unter /status und /api/v1/health (`trust_receipt_coverage`) veröffentlicht.

## Funktionen

- MCP-Endpunkt unter `/.well-known/mcp.json`: wird automatisch von KI-Agentenplattformen erkannt.
- Webhook-Outbox: zuverlässige Zustellung von Bestellungen, Versand und Rückerstattungen an das Trusteed-Backend, mit automatischem Wiederholungsversuch und Backoff.
- Agenten-Token-Verifizierung: prüft die Identität des Agenten bei jeder Checkout-Anfrage.
- Freigabe-Gate (HITL): löst die Regel R043 des Backends aus, wird die Bestellung zur Freigabe durch einen Menschen zurückgehalten, statt abgeschickt zu werden.
- Trust Receipts: jeder Kauf, den ein Agent per MCP über Trusteed tätigt, erzeugt einen mit Ed25519 signierten Beleg; andere Kaufwege werden separat gemessen.
- Admin-Dashboard: eine SPA mit Agentensitzungen, Verkäufen, Regeln und Statusübersicht.
- Audit-Log: jede Interaktion eines Agenten wird mit Identität und Ergebnis protokolliert.

## Dokumentation

Die Handbücher liegen bislang nur auf Englisch und Spanisch vor:

- [Installationsanleitung (EN)](docs/INSTALLATION_GUIDE.md) ([ES](docs/INSTALLATION_GUIDE_ES.md)): Voraussetzungen, Installation, Verbindung, Überprüfung, Fehlersuche
- [Benutzerhandbuch (EN)](docs/USER_GUIDE.md) ([ES](docs/USER_GUIDE_ES.md)): täglicher Umgang mit dem Admin-Panel und den Geschäftsregeln
- [Referenzhandbuch (EN)](docs/REFERENCE_MANUAL.md) ([ES](docs/REFERENCE_MANUAL_ES.md)): Endpunkte, Konfigurationspfade, CLI-Befehle, Datenmodell

## Kompatibilität

| Magento-Version | PHP | Status |
|-----------------|-----|--------|
| Open Source 2.4.7 | 8.2, 8.3 | ✅ Unterstützt |
| Open Source 2.4.8 | 8.2, 8.3 | ✅ Unterstützt |
| Adobe Commerce 2.4.7 | 8.2, 8.3 | ✅ Unterstützt |
| Adobe Commerce 2.4.8 | 8.2, 8.3 | ✅ Unterstützt |

## Voraussetzungen

- Magento Open Source oder Adobe Commerce 2.4.7+
- PHP 8.2 oder 8.3
- Ein Trusteed-Konto ([kostenlos registrieren auf trusteed.xyz](https://trusteed.xyz))

## Installation

### Über Composer (von GitHub, noch kein Packagist-Eintrag)

Dieses Paket ist **noch nicht auf Packagist veröffentlicht**, daher kann Composer es
nicht allein über den Namen auflösen. Fügen Sie zuerst das Repository in die
`composer.json` Ihres Magento-Projekts ein:

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/Trusteedxyz/agentic-commerce-magento" }
  ]
}
```

Danach installieren Sie es:

```bash
composer require trusteed/agentic-commerce-magento:^1.2
bin/magento module:enable Trusteed_AgenticCommerce
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

### Manueller Upload

1. **Laden Sie die installierbare `.zip`** von der
   [**⬇ neuesten GitHub Release**](https://github.com/Trusteedxyz/agentic-commerce-magento/releases/latest)
   herunter. Die angehängte Datei heißt `trusteed-agentic-commerce-magento-<Version>.zip`.
   Alle veröffentlichten Versionen finden Sie auf der [Releases-Seite](https://github.com/Trusteedxyz/agentic-commerce-magento/releases).
2. Entpacken Sie das Archiv nach `app/code/Trusteed/AgenticCommerce/`
3. Führen Sie die obigen `bin/magento`-Befehle im Root-Verzeichnis Ihres Magento aus

## Konfiguration

1. Melden Sie sich in Ihrem Magento-**Admin Panel** an
2. Gehen Sie zu **Trusteed → Configuración** (der Einrichtungsassistent)
3. Klicken Sie auf **Conectar con Trusteed →** und autorisieren Sie Ihren Shop im Popup-Fenster, das sich öffnet
4. Wählen Sie die Store-Ansichten aus, die Sie KI-Agenten zugänglich machen möchten
5. Klicken Sie auf **Guardar**

### Erweiterte Einstellungen

Gehen Sie zu **Stores → Configuration → Trusteed → Agentic Commerce**:

**API Connection** (`trusteed_general/general`):

| Einstellung | Beschreibung |
|---------|-------------|
| API Base URL | Endpunkt des Trusteed-Backends, z. B. `https://api.trusteed.xyz` |
| Merchant ID | Ihre Händlerkennung |
| Integration Token | Verschlüsselt. Authentifiziert diesen Shop gegenüber der Trusteed-API |
| Webhook Secret | Verschlüsselt. Prüft die Signaturen eingehender Webhooks |
| Internal HMAC Secret | Verschlüsselt. Signiert interne Heartbeat- und Admin-Aufrufe (Header `X-Trusteed-Connection-Id`, `X-Trusteed-Timestamp` und `X-Trusteed-Signature`, HMAC-SHA256); wird vom Trusteed-Betrieb bereitgestellt |
| Webhook Secret Version | Beim Rotieren des Webhook-Secrets hochzählen |
| Connection ID | Wird von Trusteed nach dem Verbinden des Shops ausgegeben; identifiziert diesen Shop bei der Webhook-Zustellung |

**Features** (`trusteed_general/features`):

| Einstellung | Beschreibung |
|---------|-------------|
| Enable WebMCP Bridge | Bindet die JavaScript-Bridge im Shop-Frontend ein. Bei Hyvä- und PWA-Studio-Themes automatisch deaktiviert |
| Enable Phase B (Embedded SPA) | Für ein künftiges Release reserviert. Lassen Sie die Option aus, sofern der Trusteed-Support nichts anderes sagt |

Das Durchsetzungsverhalten (einschließlich des Human-in-the-Loop-Gates R043) wird hier nicht
konfiguriert: Es richtet sich nach den Regeln, die Sie unter **Trusteed → Mis Reglas** festlegen, und
nach dem signierten Regel-Snapshot, den das Backend ausliefert. Agenten-Tokens werden bis zu einem
Höchstalter von 330 Sekunden akzeptiert (zuzüglich einer Toleranz von 30 Sekunden auf `exp`); dieses
Zeitfenster ist im Konnektor fest hinterlegt und keine Einstellung.

## Admin-Seiten

Nach der Installation erscheint in der Seitenleiste des Magento-Admins ein **Trusteed**-Menü:

| Seite | Route | Beschreibung |
|------|------|-------------|
| Inicio | `trusteed/dashboard` | „Start“: Übersicht über Agentensitzungen und Aktivität |
| ¿Cómo va mi tienda? | `trusteed/health` | „Wie läuft mein Shop?“: Verbindungszustand und Trust Score |
| Mis ventas | `trusteed/ventas` | „Meine Verkäufe“: von Agenten ausgelöste Bestellungen und ihre Trust Receipts |
| A quién le vendo | `trusteed/agentes` | „Wem ich verkaufe“: von Ihrem Shop gesehene Agenten-Identitäten |
| Mis Reglas | `trusteed/reglas` | „Meine Regeln“: Geschäftsregeln, die beim Checkout angewendet werden |
| Métodos de pago | `trusteed/pagos` | „Zahlungsarten“: von Trusteed gemeldete Zahlungswege |
| Seguridad | `trusteed/seguridad` | „Sicherheit“: Audit-Log und Anomalie-Warnungen |
| Ajustes | `trusteed/ajustes` | „Einstellungen“, Modulkonfiguration |
| Configuración | `trusteed/setup/wizard` | „Konfiguration“, Einrichtungsassistent (Shop verbinden / neu verbinden) |

## Deinstallation

```bash
bin/magento module:disable Trusteed_AgenticCommerce
bin/magento setup:upgrade
composer remove trusteed/agentic-commerce-magento
```

So entfernen Sie die Datenbanktabellen:

```bash
bin/magento setup:db-declaration:generate-whitelist --module-name=Trusteed_AgenticCommerce
# Then manually drop: trusteed_webhook_outbox
# And columns on sales_order: trusteed_receipt_uri, trusteed_receipt_status
```

## Das Dashboard zur Agenten-Bereitschaft

**Finden mich Agenten?** ist eine Seite in Ihrem Verwaltungsbereich, die eine
einzige Frage beantwortet: Wenn ein KI-Einkaufsagent Ihren Shop besucht, bekommt
er das, was Sie glauben, dass er bekommt?

Es wird nie eine einzelne Note angezeigt. Drei Spalten, die nicht gemittelt
werden, weil sie unterschiedliche Fragen beantworten und sich zu Recht
widersprechen können:

| Spalte | Was sie bedeutet |
| --- | --- |
| **Was ein Dritter sagt** | Das Urteil eines externen Scanners, wörtlich zitiert und nie in eine eigene Skala umgerechnet |
| **Stimmt überein, was Sie sagen, mit dem, was Sie tun?** | 16 Prüfungen, die das, was Ihr Shop **ankündigt**, mit dem vergleichen, was er **tatsächlich antwortet**. Genau das kann kein externer Scanner leisten: Es braucht Ihre Zugangsdaten |
| **Was wir gesehen haben** | Echter Agentenverkehr im gewählten Zeitraum: welche Agenten kamen, welche Werkzeuge sie nutzten, wie weit sie kamen und woran sie scheiterten |

Eine Prüfung, die nicht durchgeführt werden konnte, wird als **nicht geprüft**
ausgewiesen, mit Begründung. Sie wird nie stillschweigend verworfen und nie als
bestanden gewertet.

### Was jede Prüfung betrachtet

| Prüfung | Was sie erkennt |
| --- | --- |
| C1 | Sie kündigen Werkzeuge an, die Ihr Shop nicht bereitstellt |
| C2 | Sie kündigen ein Checkout-Protokoll an, dessen Endpunkt nicht antwortet |
| C3 | Der Katalogpreis ist nicht der berechnete Preis |
| C4 | Als verfügbar angekündigt, obwohl nicht verfügbar |
| C5 | Ihre Rückgaberichtlinie sagt je nach Quelle etwas anderes |
| C6 | Sie kündigen etwas als verfügbar an, das abgeschaltet ist |
| C7 | Aktivierte Regeln, die mangels Daten nicht greifen können |
| C8 | Ihre Regeln beobachten, blockieren aber nicht |
| C9 | Die angekündigte Authentifizierungsmethode funktioniert nicht |
| C10 | Ein Agent kann jeden Betrag ohne Ihre Bestätigung kaufen |
| C11 | Die Verkaufsstelle verwendet abgelaufene Regeln |
| C12 | Vorgänge ohne signierten Beleg |
| C13 | Angekündigte Adressen, die nicht funktionieren |
| C14 | Agenten sehen veraltete Daten Ihres Shops |
| C15 | Identitätsnachweise kurz vor Ablauf |
| C16 | Die zugesagte Lieferzeit ist nicht die eingehaltene |

Einige Prüfungen brauchen mehr als Ihre Einstellungen, und die Seite sagt es,
statt eine Lücke zu lassen:

- C3, C4, C5 und C14 erfordern einen verbundenen Shop. Sie vergleichen mit
  Ihrem echten Katalog, und ohne Zugangsdaten gibt es nichts zu vergleichen.
- C16 erfordert ausgelieferte Bestellungen. Die Prüfung vergleicht Zusage und
  tatsächliche Einhaltung, was ohne Historie nicht möglich ist.
- Diesmal gab es nichts zu vergleichen: C12 etwa hat nichts zu prüfen, bevor
  ein Agent tatsächlich einen Kauf abgeschlossen hat, und das ist kein Fehler.

Die Prüfungen laufen einmal täglich, und die Seite zeigt das Ergebnis **mit
seinem Datum**, damit niemand das Urteil von gestern für das von heute hält.

## Änderungsprotokoll

### 1.3.21

- Sicherheit: die Integration „Trusteed“ erhält in einem echten Shop keine `Magento_Sales::*`-Berechtigung mehr (der Connector liest nur Katalog, Bestand und Shop-Einstellungen). `bin/magento setup:upgrade` kürzt eine bestehende Integration; ihr Token bleibt unberührt.
- Hinzugefügt: signiert ein Browser-Agent seine Navigation mit Web Bot Auth, aber nicht die letzte Anfrage, die die Bestellung auslöst, wird die verifizierte Signatur 30 Minuten in der serverseitigen Sitzung Ihres Shops gemerkt, gebunden an denselben Warenkorb. Jede Bestellung speichert eine kurze Spur der Signaturprüfung in einer neuen Spalte `trusteed_browser_signature`; führen Sie nach dem Update `bin/magento setup:upgrade` aus.
- Sicherheit: nur eine verifizierte Signatur wird gemerkt, und nichts, was der Browser sendet, kann sie erzeugen.
- Hinzugefügt: neuer Tab „Agenturen mit Zugriff“ in den Einstellungen des Panels: Sie sehen, welche Agenturen die Daten Ihres Shops einsehen können, wann jede zuletzt zugegriffen hat und deren Zugriffsprotokoll. Einen ausstehenden Zugriff können Sie bestätigen oder jederzeit entziehen.
- Hinzugefügt: „Verkäufe nach Agent“: die Verkäufe, die Agenten in den letzten 30 Tagen getätigt haben, nach Agent und Kanal. Erscheint, sobald Trusteed die Daten hat.
- Hinzugefügt: eine Auswahl der Vertrauensstufe Ihrer Regeln für Agenten sowie die Möglichkeit, einen bestimmten Agenten zu sperren oder zuzulassen.
- Geändert: Beträge der Regeln werden in der Shop-Währung statt in Cent angezeigt; der Pflichtfeld-Hinweis erscheint nur, wenn das Feld fehlt.
- Geändert: Lässt sich eine Zahl nicht messen, zeigt das Panel „nicht gemessen“ statt 0.
- Geändert: verständlichere Texte zu Agenten-Aktionen in den Belegen und in den Bildschirmen für Vertrauensstufen und Agenten.

### 1.3.20

- Neu: Unter Shops > Einstellungen > Konfiguration > Trusteed > Agentic Commerce > Store policy pages wählen Sie die Seiten, auf denen Ihr Shop seine Bedingungen, seine Datenschutzerklärung sowie die Informationen zu Rückgabe und Widerruf veröffentlicht. Das Modul teilt Trusteed deren Adressen mit; für jede leer gelassene Seite wird nichts gesendet.

Die vollständige Versionshistorie steht in [CHANGELOG.md](CHANGELOG.md) (auf Englisch).

## Support

- Support-E-Mail: support@trusteed.xyz
- GitHub-Issues: [github.com/Trusteedxyz/agentic-commerce-magento/issues](https://github.com/Trusteedxyz/agentic-commerce-magento/issues)

## Lizenz

Open Software License 3.0 (OSL-3.0). Den vollständigen Text finden Sie in [LICENSE](LICENSE).
