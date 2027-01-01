[English](README.md) | [Español](README.es.md) | [Français](README.fr.md) | **Deutsch**

# Trusteed Agentic Commerce für Magento 2

Prüfen Sie zuerst Ihren Shop: <https://trusteed.xyz/en/audit> · Agenturen und Integratoren: <https://trusteed.xyz/en/partners> (auf Englisch)

KI-Einkaufsagenten können inzwischen Produkte finden und im Namen von Menschen Bestellungen aufgeben. Dieses Modul lässt Sie entscheiden, was ein Agent in Ihrem Shop tun darf, und liefert Ihnen einen signierten Nachweis darüber, was er getan hat.

- **Sie setzen die Grenzen.** Bestellobergrenzen, Länder, Kategorien und Produkte, die Agenten nicht kaufen dürfen, Geschäftszeiten, welche Agenten Sie zulassen oder sperren, und Käufe, die auf Ihre Freigabe warten.
- **Sie behalten den Nachweis.** Schließt ein Agent einen Kauf über den MCP-Checkout von Trusteed in einem Shop mit aktivierter Absicherung ab, stellt Trusteed dafür eine signierte Quittung aus. Wird der Inhalt später geändert, schlägt die Signaturprüfung fehl.
- **Sie sehen, was Agenten tun.** Welche Agenten kamen, was Ihre Regeln entschieden haben und was sie gekauft haben.

Trusteed fasst weder Ihr Geld noch Kartennummern an. Das Modul verarbeitet keine Zahlungen: Checkout und Zahlungsarten Ihres Magento bleiben, wie sie sind. Trusteed prüft weder die Identität noch das Alter von Käufern oder der Personen hinter Agenten.

**Status:** Die Magento-Integration gehört zum Gründerhändler-Programm von Trusteed, mit kostenloser begleiteter Einrichtung („Mit Begleitung“). Wir richten sie gemeinsam mit Ihnen ein.

## Was das Modul enthält

### Kontrolle

| Funktion | Wo | Hinweise |
|----------|----|----------|
| **Geschäftsregeln im Checkout.** Bevor Magento die Bestellung anlegt, bittet das Modul Trusteed, Ihre Regeln zu prüfen; eine Bestellung, die eine Regel blockiert, wird nicht angelegt. | Trusteed → My rules | Sie wählen, welche Regeln aktiv sind |
| **Freigabe vor der Zahlung.** Eine Regel kann den Kauf eines Agenten pausieren, bis Sie ihn freigeben oder ablehnen. | Trusteed → My sales → To approve | Gilt, sobald Sie die Regel einschalten |
| **Wie weit Agenten gehen dürfen.** Wählen Sie eine Stufe: *Quote without charging*, *Purchase with approval* oder *Delegated purchase*. Sie können jederzeit zurückgehen; Ihre Grenzen bleiben erhalten. | Trusteed → My rules | Das Panel kennzeichnet jede Stufe als Verfügbar, Mit Begleitung oder Geplant |
| **Bestimmte Agenten zulassen oder sperren** sowie Gastkäufe ein- oder ausschalten. | Trusteed → My rules / Agents | |
| **Was Agenten sehen dürfen.** Produkte und Kategorien haben die Einstellung *Visible to Agents*. | Katalog → Produkt oder Kategorie | Standardmäßig sichtbar |
| **Welche Tools Ihr Shop Agenten anbietet.** | Trusteed → Settings | Basisumfang, bis Sie eine Liste speichern |

Ein Ausfall von Trusteed blockiert Ihre menschlichen Käufer nicht. Antwortet unser Dienst nicht, laufen die shopweiten Regeln, die für alle gelten (Bestellobergrenze, Länder, Geschäftszeiten und Ähnliches), weiterhin innerhalb von Magento, auf Grundlage des zuletzt verifizierten Regelstands. Käufe von Agenten werden in diesem Fall standardmäßig gestoppt.

### Nachweis

| Funktion | Wo |
|----------|----|
| **Activate my protection.** Erzeugt den Schlüssel, mit dem Trusteed die Quittungen Ihres Shops signiert. Nichts aktiviert ihn für Sie. | Trusteed → Home |
| **Signierte Quittungen** für Käufe, die Agenten über den MCP-Checkout von Trusteed abschließen: mit Status, feldweise lesbar und als ZIP herunterladbar. | Trusteed → My sales → AI Sales |
| **Quittung selbst prüfen.** Die Open-Source-Verifizierer von Trusteed prüfen eine Quittung offline: `@trusteed/verifier` (npm) und `trusteed-verifier` (PyPI). | Außerhalb von Magento |
| **Audit-Protokoll** der Agentenaktivität und der Sicherheitsänderungen. | Trusteed → My sales → Audit |

Eine Quittung ist ein signierter Eintrag darüber, was geschehen ist und was Ihre Regeln entschieden haben. Für sich allein beweist sie weder die Zahlung noch, wer in einem Streitfall recht hat, und sie ist keine qualifizierte elektronische Signatur und kein qualifizierter Zeitstempel. Andere Kaufwege (ACP REST, WebMCP, Zahlung im Browser) werden getrennt gemessen.

### Sichtbarkeit

- **Trust:** der Vertrauenswert Ihres Shops und der nächste Schritt zur Verbesserung.
- **Can AI agents buy here?** (Tab in Trust): was ein externer Scanner sagt, ob das, was Ihr Shop ankündigt, mit dem übereinstimmt, was er tatsächlich antwortet, und welche Agenten ihn besucht haben. Drei getrennte Spalten, nie eine Durchschnittsnote; eine Prüfung, die nicht laufen konnte, sagt das und nennt den Grund.
- **Sales by agent** (Name im Panel): bestätigte Agentenbestellungen der letzten 30 Tage, nach Agent und Kanal.
- **Agencies with access** (Settings): welche Agentur die Daten Ihres Shops sehen kann, wann sie zuletzt zugegriffen hat, und eine Schaltfläche, um den Zugriff zu bestätigen oder zu entziehen.
- **Payment methods:** die Zahlungswege, die Trusteed für Ihren Shop meldet. Zahlungen in digitaler Währung über x402 sind im Test (kein echtes Geld).

### Auffindbarkeit

Nach der Verbindung veröffentlicht Ihr Shop auf der eigenen Domain:

- `/.well-known/mcp.json`: ein signiertes Manifest mit Identität und Fähigkeiten Ihres Shops. Es listet noch keine Endpunkte auf und ist ein Auffindungsdokument, nicht der MCP-Endpunkt selbst.
- `/.well-known/ucp`: das UCP-Profil Ihres Shops, von Trusteed erzeugt. Das Modul liefert es von Ihrer Domain aus weiter (HTTP 200, 5 Minuten im Cache); nur wenn Trusteed nicht oder fehlerhaft antwortet und keine aktuelle Kopie vorliegt, leitet es (302) zu Trusteed um.
- `/.well-known/agent-card.json`: die Agent Card Ihres Shops, von Trusteed erzeugt. Das Modul prüft, dass sie ein JSON-Objekt ist, liefert sie unverändert aus und hält eine Kopie 5 Minuten im Magento-Cache (einen Fehler 1 Minute). Antwortet Trusteed nicht, liefert einen Fehler oder kennt den Shop nicht, antwortet das Modul mit einem JSON-404 (`agent_card_unavailable`). Solange der Shop nicht verbunden ist, beantwortet das Modul die URL nicht und die normale 404-Seite von Magento erscheint.
- `/llms.txt`: ein kurzer Text, vom Modul ausgeliefert, der auf die drei Dokumente oben und auf den Kauf-Skill von Trusteed verweist und WebMCP nur erwähnt, wenn Sie es aktiviert haben. Solange der Shop nicht verbunden ist, beantwortet das Modul die Anfrage nicht. Eine physische `pub/llms.txt` hat Vorrang vor der des Moduls.
- `/nlweb/products`: Ihr für Agenten sichtbarer Katalog als strukturierte Daten.

### Optional, für Browser-Agenten

Unter **Stores → Configuration → Trusteed → Agentic Commerce → Features**:

| Einstellung | Was sie bewirkt | Standard |
|-------------|-----------------|----------|
| Browser agent signature (Web Bot Auth) | Prüft die Signatur von Browser-Agenten (RFC 9421). *Observe* prüft und protokolliert; *Enforce* behandelt die Bestellung zusätzlich als von diesem verifizierten Agenten aufgegeben. | Observe |
| WebMCP checkout tools | Erlaubt einem Browser-Agenten, den Checkout zu lesen und auszufüllen. Er gibt die Bestellung nie auf: Der Käufer bestätigt. | Aus |
| Enable WebMCP Bridge | Fügt das Bridge-Skript im Shop hinzu: Ein Browser-Agent kann den Katalog durchsuchen und einen Gast-Warenkorb verwalten. Dieser Warenkorb ist unabhängig vom Warenkorb des Shops: Der Käufer muss die Artikel im Shop hinzufügen oder prüfen, bevor er bezahlt. Er gibt die Bestellung nie auf: Der Käufer bestätigt im Shop-Checkout. Magentos eigene öffentliche REST-API (`/V1/guest-carts/…`) gibt es mit oder ohne dieses Modul, und es ändert sie nicht. Bei Hyvä- und PWA-Studio-Themes automatisch deaktiviert: Der Patch schreibt nur den Wert im Standard-Scope, bei der Installation oder beim Speichern des Assistenten, und eine auf Website-Ebene gespeicherte `1` überschreibt ihn. Grenzen: Produkte mit Optionen (konfigurierbare) lassen sich nicht hinzufügen (Magento antwortet 400); `search` braucht aktiviertes GraphQL; Tools werden nur registriert, wenn der Browser `toolManager` oder `navigator.modelContext` bereitstellt; es ist nicht die gemeinsame Bridge 0.3.x (keine Netzwerk-Tools, kein Skill für die Kaufberatung); bei verbundenem Shop überdeckt die `/llms.txt` des Moduls eine CMS-Seite oder URL-Umschreibung mit diesem Pfad. | Aus |

## Video-Anleitung

[![Video-Anleitung: Trusteed für Magento 2 installieren und einrichten](https://img.youtube.com/vi/VoVc5h3S7PU/maxresdefault.jpg)](https://youtu.be/VoVc5h3S7PU)

**[Screencast ansehen](https://youtu.be/VoVc5h3S7PU)**: Installation und Konfiguration von Modul 1.3.16, etwa 6 Minuten. Einige Menünamen haben sich seitdem geändert; folgen Sie den Schritten unten.

## Dokumentation

Die folgenden Anleitungen wurden für 1.2 geschrieben; einige Menünamen weichen ab.

- [Installationsanleitung](docs/INSTALLATION_GUIDE.md) ([ES](docs/INSTALLATION_GUIDE_ES.md)): Voraussetzungen, Installation, Verbindung, Prüfung, Fehlerbehebung.
- [Benutzerhandbuch](docs/USER_GUIDE.md) ([ES](docs/USER_GUIDE_ES.md)): tägliche Nutzung des Admin-Panels und der Geschäftsregeln.
- [Referenzhandbuch](docs/REFERENCE_MANUAL.md) ([ES](docs/REFERENCE_MANUAL_ES.md)): Endpunkte, Konfigurationspfade, CLI-Befehle, Datenmodell.
- [CHANGELOG.md](CHANGELOG.md): was sich in jeder Version geändert hat (auf Englisch).

## Voraussetzungen

- Magento Open Source oder Adobe Commerce 2.4.7 oder neuer (wie vom Modul deklariert)
- PHP 8.2 oder neuer (die Installationsanleitung nennt PHP 8.2 und 8.3 mit Magento 2.4.7 und 2.4.8)
- PHP-Erweiterungen `curl`, `json`, `openssl` und `sodium`
- Laufender Magento-Cron: Bestellungen werden jede Minute aus einer Warteschlange an Trusteed übermittelt
- Ein Trusteed-Konto, das bei der Verbindung des Shops angelegt wird

## Installation

### Über Composer (von GitHub)

Fügen Sie das Repository zur `composer.json` Ihres Magento-Projekts hinzu, damit Composer das Paket direkt von GitHub installiert:

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/Trusteedxyz/agentic-commerce-magento" }
  ]
}
```

Installieren Sie es dann:

```bash
composer require trusteed/agentic-commerce-magento:^1.3
bin/magento module:enable Trusteed_AgenticCommerce
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

### Manueller Upload

1. **Laden Sie die installierbare `.zip`** vom [**⬇ neuesten GitHub-Release**](https://github.com/Trusteedxyz/agentic-commerce-magento/releases/latest) herunter. Die angehängte Datei heißt `trusteed-agentic-commerce-magento-<Version>.zip`. Alle veröffentlichten Versionen stehen auf der [Releases-Seite](https://github.com/Trusteedxyz/agentic-commerce-magento/releases).
2. Entpacken Sie sie nach `app/code/Trusteed/AgenticCommerce/`
3. Führen Sie die obigen `bin/magento`-Befehle im Magento-Stammverzeichnis aus

## Aktualisieren

```bash
composer update trusteed/agentic-commerce-magento
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

**Löschen Sie vor dem Deployment im Magento-Stammverzeichnis die veröffentlichten Dateien des Moduls**: `find pub/static var/view_preprocessed -type d -name Trusteed_AgenticCommerce -prune -exec rm -rf {} +`. Magento überschreibt eine bereits veröffentlichte Datei nicht, auch nicht mit `-f`.

Führen Sie nach dem Update `bin/magento setup:upgrade && bin/magento setup:di:compile` und danach `bin/magento cache:flush` aus. Im Produktionsmodus führen Sie vor `cache:flush` zusätzlich `bin/magento setup:static-content:deploy -f` aus; ohne das bleibt das alte Bridge-Skript (0.2.0, das Bestellungen ohne Bestätigung des Käufers aufgeben konnte) in `pub/static`. Im Entwicklermodus löschen Sie vorher `generated/code/Trusteed/AgenticCommerce` (der generierte Interceptor des Routers hat sich geändert).

Haben Sie „Enable WebMCP Bridge“ in einer früheren Version aktiviert (damals wirkungslos), beginnt die Bridge nach diesem Update zu arbeiten: Prüfen Sie die Einstellung.

**Wenn Sie von 1.3.20 oder früher kommen, ist `bin/magento setup:upgrade` erforderlich.** Es fügt der Bestelltabelle eine Spalte hinzu und kürzt die Berechtigungen der Integration „Trusteed“ (nur Katalog, Bestand und Shop-Einstellungen; ihr Token bleibt unberührt).

## Shop verbinden

1. Öffnen Sie im Magento-Admin **Trusteed → Connect your store**.
2. Klicken Sie auf **Connect with Trusteed →** und autorisieren Sie Ihren Shop im sich öffnenden Fenster.
3. Wählen Sie die Store-Views, die Sie KI-Agenten zeigen möchten, und klicken Sie auf **Save Configuration**.
4. Gehen Sie zu **Trusteed → Home** und klicken Sie auf **Activate my protection**. Ohne diesen Schritt gibt es keinen Schlüssel zum Signieren Ihrer Quittungen.
5. Optional: Wählen Sie unter **Stores → Configuration → Trusteed → Agentic Commerce → Store policy pages** Ihre Seiten für AGB, Datenschutz und Rückgabe. Trusteed erhält nur die Adresse jeder gewählten Seite.
6. Öffnen Sie **Trusteed → My rules** und schalten Sie die gewünschten Regeln ein.

Wurde die Verbindung nicht abgeschlossen, zeigt der Admin einen Hinweis: Ihre Regeln werden erst angewendet, wenn sie abgeschlossen ist.

### Erweiterte Einstellungen

**Stores → Configuration → Trusteed → Agentic Commerce → API Connection** enthält die Verbindungsdaten, die das Modul beim Verbinden ausfüllt: API-Basis-URL, Händler-ID, Integrations-Token und Webhook-Secret (beide verschlüsselt), Version des Webhook-Secrets und Verbindungs-ID. Außerdem gibt es einen optionalen „Legacy internal key“: Er ist nicht nötig, da das Modul seine internen Aufrufe mit einem aus Ihrer Verbindung abgeleiteten Schlüssel signiert; er bleibt nur als Rückfall für Shops, die schon einen hatten. Lassen Sie „Enable Phase B“ ausgeschaltet; es ist reserviert.

Das Modul akzeptiert ein Agenten-Token höchstens 300 Sekunden ab Ausstellung; ein Spielraum von 30 Sekunden gleicht Uhrenabweichungen bei Ablauf- und Ausstellungszeit aus. Jedes Token ist nur einmal verwendbar. Dieses Zeitfenster ist im Connector fest vorgegeben; es ist keine Einstellung.

## Admin-Seiten

Nach der Installation erscheint in der Magento-Admin-Seitenleiste ein Menü **Trusteed**:

| Seite | Beschreibung |
|-------|--------------|
| Home | Überblick über die Agentenaktivität und die Schaltfläche **Activate my protection** |
| My sales | Bestellungen, signierte Quittungen (AI Sales), Schlüssel, Audit-Protokoll und Käufe, die auf Freigabe warten |
| Agents | Von Ihrem Shop gesehene Agenten und Gastkäufe |
| My rules | Im Checkout angewendete Geschäftsregeln und wie weit Agenten gehen dürfen |
| Payment methods | Von Trusteed gemeldete Zahlungswege |
| Trust | Vertrauenswert, nächster Schritt und der Tab **Can AI agents buy here?** |
| Settings | Von Ihrem Shop angebotene Tools, Agenturen mit Zugriff, Checkout und WebMCP |
| Connect your store | Shop verbinden oder neu verbinden |

## Was das Modul an Trusteed sendet

- Bei jedem Checkout, bevor Magento die Bestellung anlegt (Käufer und Agenten): Warenkorbsumme und Währung, Positionen (Produkt-ID, SKU, Menge, Einzelpreis), Kategorien, Gutscheincodes, Rechnungs- und Lieferland, Code der Zahlungsart und Lagerbestand, damit Ihre Regeln entscheiden können. Kein Name, keine E-Mail, keine Straßenadresse.
- Statusänderungen von Bestellungen (Bestellnummer, Gesamtbetrag, Status und Zustand; bei Agentenbestellungen der Agent und der Kanal). Die E-Mail-Adresse des Kunden wird nicht gesendet.
- Lieferungen und Erstattungen.
- Fehlgeschlagene Zahlungen und abgelehnte Gutscheincodes, für die Missbrauchsregeln. Kartennummern werden nicht gesendet.
- Die Adressen der von Ihnen gewählten Richtlinienseiten, falls vorhanden.
- Ein Lebenszeichen, das die Verzögerung der Bestellwarteschlange meldet, und stündlich ein Bericht darüber, welche Warenkorb-Signale Ihre Installation liefert.
- Über die von Ihnen autorisierte Integration „Trusteed“ liest Trusteed Ihren Katalog, Ihren Bestand und die Shop-Einstellungen.
- Eine Meldung, wenn das Modul installiert (Magento- und Modulversion) oder deinstalliert wird, sowie die Support-Nachrichten, die Sie aus dem Panel senden.

## Befehlszeile

| Befehl | Was er tut |
|--------|------------|
| `bin/magento trusteed:check-webserver` | Prüft, ob Ihr Webserver `/.well-known/mcp.json` korrekt ausliefert |
| `bin/magento trusteed:webhook:status` | Zeigt die Zustellwarteschlange der Bestellungen |

## Deinstallation

```bash
bin/magento module:uninstall Trusteed_AgenticCommerce
```

Das benachrichtigt auch Trusteed, und Ihr Shop verschwindet aus dem öffentlichen Verzeichnis. Löschen Sie außerdem die Integration „Trusteed“ unter System → Integrations, um ihren Zugriff zu widerrufen. Das manuelle Löschen der Dateien oder `module:disable` plus `composer remove` kann diese Benachrichtigung nicht senden.

Um auch die Daten des Moduls zu entfernen, löschen Sie die Tabelle `trusteed_webhook_outbox`, die Spalten `trusteed_receipt_uri`, `trusteed_receipt_status` und `trusteed_browser_signature` von `sales_order` sowie das Produkt- und Kategorie-Attribut `is_agentic_visible`.

## Can AI agents buy here?

Dieser Tab in **Trust** beantwortet eine Frage: Bekommt ein KI-Einkaufsagent, der Ihren Shop besucht, das, was Sie glauben, dass er bekommt? Er zeigt nie eine einzelne Note. Drei Spalten, nie gemittelt, weil sie unterschiedliche Fragen beantworten und berechtigterweise voneinander abweichen können:

| Spalte | Was sie ist |
|--------|-------------|
| **Was andere sagen** | Das Urteil eines externen Scanners, wörtlich zitiert und nie in eine eigene Skala umgerechnet |
| **Was Sie versprechen und was Sie tun** | Prüfungen, die gegenüberstellen, was Ihr Shop *ankündigt*, und was er *tatsächlich antwortet*. Das kann kein externer Scanner: Es braucht Ihren verbundenen Shop |
| **Was wir gesehen haben** | Echter Agentenverkehr im gewählten Zeitraum: welche Agenten kamen, welche Tools sie nutzten, wie weit sie kamen und wo sie scheiterten |

Eine Prüfung, die nicht laufen konnte, wird als **nicht geprüft** mit Begründung angezeigt. Sie wird nie stillschweigend weggelassen und nie als bestanden gezählt. Einige Prüfungen setzen einen verbundenen Shop, gelieferte Bestellungen oder einen bereits erfolgten Agentenkauf voraus; die Seite sagt das, statt eine Lücke zu lassen. Die externe Analyse wird einmal täglich angefordert, und jedes Ergebnis zeigt sein Datum. Die Details jeder Prüfung stehen im [Benutzerhandbuch](docs/USER_GUIDE.md).

## Änderungsprotokoll

### 1.3.27

- **Sicherheit: Prüfen Sie Ihren Shop, wenn Sie von 1.3.23 oder älter** mit `setup:upgrade --keep-generated` oder nur mit `setup:static-content:deploy -f` aktualisiert haben: Er liefert möglicherweise noch die alte WebMCP-Bridge aus, die Bestellungen ohne Bestätigung des Käufers aufgeben konnte (nur bei eingeschaltetem „Enable WebMCP Bridge“). Führen Sie nach dem Update im Magento-Stammverzeichnis `find pub/static -name webmcp-bridge.min.js -exec sha256sum {} +` aus; beginnt eine Zeile **nicht** mit `78a6601200a9`, ist es ein altes Skript: Löschen Sie die veröffentlichten Dateien des Moduls, führen Sie das Deployment aus und leeren Sie den Cache (Befehle unten).
- Das Modul-Panel legt in der Administrationsseite keine globalen JavaScript-Variablen mehr an; diese konnten mit anderen Skripten kollidieren und das Panel leer lassen.
- Behoben: das Modul-Panel und die WebMCP-Skripte im Shop, die frühere Versionen in veraltetem Stand ausgeliefert haben. Die Zähler sagen, dass Käufe eine Freigabe brauchten; das Löschen gespeicherter Zugangsdaten eines Zahlungsanbieters fragt nach; die WebMCP-Checkout-Tools (standardmäßig aus) werden jetzt unabhängig von der Ladereihenfolge der Skripte registriert.
- Neu: Spalte „Angegebener Name“ für Agenten in den Verkäufen und bei eingeladenen Agenten (Angabe des Agenten, von Trusteed nicht geprüft).
- **Nach dem Update im Magento-Stammverzeichnis die veröffentlichten Dateien des Moduls löschen (`find pub/static var/view_preprocessed -type d -name Trusteed_AgenticCommerce -prune -exec rm -rf {} +`), im Produktionsmodus `bin/magento setup:static-content:deploy -f` und danach `bin/magento cache:flush` ausführen**; das Deployment allein überschreibt sie nicht und das alte JavaScript wird weiter ausgeliefert. Keine Datenbankänderung.

### 1.3.26

- Nur Paketierung: Das Composer-Archiv enthält die Tests und die CI-Konfiguration nicht mehr. Keine Änderung an Code oder Datenbank.

### 1.3.25

- Neu: `/.well-known/agent-card.json` wird jetzt vom Modul ausgeliefert: die Agent Card von Trusteed für Ihren Shop, als JSON-Objekt geprüft und unverändert ausgeliefert. Sie wird auf dem Server zwischengespeichert (gültige Karte 5 Minuten, Fehler 1 Minute; ein Query-String umgeht das nicht), sodass die Route Ihren Shop nicht bei jeder Anfrage die Trusteed-API aufrufen lassen kann. Antwortet Trusteed nicht, liefert einen Fehler oder kennt den Shop nicht, antwortet das Modul mit einem JSON-404 (`agent_card_unavailable`), nie mit HTML oder einem 500; ist das Modul nicht verbunden, erscheint die normale 404-Seite von Magento. `/llms.txt` verlinkt sie jetzt, und die Webserver-Snippets und die Anleitung nennen die Route.
- Tests: Die fünf Konformitäts-Testklassen, die die CI ausschloss, laufen jetzt in der CI, und ein Test mit echtem HTTPS-Transport deckt Weiterleitungen, Zertifikatsprüfung, Größe, Zeitlimit und Signatur-Header ab. Unit-Suite: 882 Tests, 3344 Assertions unter PHP 8.2 und 8.3. Vollständiges `setup:di:compile` im Produktionsmodus: ohne Fehler unter Magento 2.4.7-p4 mit PHP 8.3.
- Auf einem Demonstrations-Shop ausprobiert (Magento 2.4.7-p4, PHP 8.3, Developer-Modus): Die ausgelieferte Karte ist Byte für Byte identisch mit der der API; 30 Anfragen bei zwischengespeicherter Karte führen zu 0 Aufrufen der API, 10 bei leerem Cache zu 1; die geprüften Fehler antworten mit 404 und genau einer Warnung; nach der Rückkehr zu 1.3.24 sind Dateien und HTTP-Status wieder dieselben. Nicht gemessen: Produktionsmodus, echter Datenverkehr, ein Kauf, Magento 2.4.8, Adobe Commerce.
- Von 1.3.24 aus keine Datenbankänderung: `setup:upgrade` ist nicht nötig (ab 1.3.20 oder früher weiterhin schon). Im Produktionsmodus `bin/magento setup:di:compile` ausführen, danach `bin/magento cache:flush`; im Developer-Modus zuvor `generated/code/Trusteed/AgenticCommerce` löschen. Diese Version behebt sonst nichts. Details in `CHANGELOG.md`.

### 1.3.24

- Sicherheit: WebMCP-Bridge-Skript 0.2.2. `window.WebMCP.checkout` legt keine Bestellungen mehr an (das Skript 0.2.0 tat dies ohne Bestätigung durch den Käufer); es sendet keine Anfrage und antwortet mit `requires_buyer_confirmation` und der Checkout-URL des Shops. Die Bridge läuft nur bei aktiviertem „Enable WebMCP Bridge“.
- Behoben: Die WebMCP-Bridge wird jetzt auf den Shopseiten ausgegeben (zuvor nie); `search` funktioniert für Gäste über anonymes GraphQL (GraphQL muss aktiviert sein); `estimateShipping` akzeptiert `{shippingAddress}` und prüft die Adresse; `search`-Ergebnisse enthalten `type`. Die Tools werden außerdem in `window.toolManager` oder `navigator.modelContext` registriert, wenn der Browser sie bereitstellt.
- Behoben: Von 1.3.6 bis 1.3.23 schlug `bin/magento setup:di:compile` in allen Shops mit dem Modul fehl, unabhängig von den Einstellungen, weil `Controller/Webmcp/Checkout.php` eine Schnittstelle aus einem nicht existierenden Namespace importierte. Läuft Ihr Shop im Produktionsmodus, aktualisieren Sie auf 1.3.24. Gemessen unter Magento 2.4.7: Die vollständige Kompilierung schlägt mit 1.3.23 fehl und läuft mit 1.3.24 durch. Derselbe Import ließ `POST /trusteed/webmcp/checkout/` mit HTTP 500 statt 404 antworten.
- Behoben: Der Admin-Hinweis „enforcement not provisioned“ wird jetzt für den Adminbereich registriert (zuvor dort, wo dieser Bereich ihn nicht liest).
- Neu: `/llms.txt` wird vom Modul ausgeliefert, mit Links zu `/.well-known/mcp.json`, `/.well-known/ucp` und zur Kauf-Skill von Trusteed.
- Keine Datenbankänderung. Nach dem Update `bin/magento setup:upgrade && bin/magento setup:di:compile` und dann `bin/magento cache:flush` ausführen. Im Produktionsmodus vor `cache:flush` `bin/magento setup:static-content:deploy -f` ausführen; im Developer-Modus zuvor `generated/code/Trusteed/AgenticCommerce` löschen. Details in `CHANGELOG.md`.

### 1.3.23

- Dokumentation: Benutzer-, Installations- und Referenzhandbuch (EN und ES) beschreiben jetzt, was das Modul tut. Sie beschreiben kein „Trust Receipts“-Menü, keinen Beleg-Verifizierer und kein Beleg-Abzeichen auf der Bestellseite mehr: Das Modul enthält nichts davon. Belege gibt es nur für Käufe über den MCP-Checkout von Trusteed bei aktiviertem Schutz; x402-Zahlungen sind im Test (kein echtes Geld).
- Behoben: `etc/db_schema_whitelist.json` führt den Index auf, den Magento für `(status, next_attempt_at, created_at)` tatsächlich anlegt.
- Keine Datenbankänderung in dieser Version. Bei Update von 1.3.20 oder früher: `bin/magento setup:upgrade` ausführen. Im Produktionsmodus `bin/magento setup:static-content:deploy` und `bin/magento cache:flush` ausführen, damit die neuen Panel-Texte erscheinen.

### 1.3.22

- Geändert: Das im Modul enthaltene Checkout-Tools-Skript registriert die Tools in `window.toolManager`, wenn der Browser es bereitstellt, sonst in `modelContext`. Ist „WebMCP-Checkout-Tools“ (im Admin: „WebMCP checkout tools“) deaktiviert, ändert sich nichts.
- Keine Datenbankänderung in dieser Version. Bei Update von 1.3.20 oder früher: nach dem Update `bin/magento setup:upgrade` ausführen.
- Geändert (Panel): `get_site_map` und `get_page_content` werden jetzt als Trusteed-Dokumentation bezeichnet („Trusteed-Sitemap abrufen“ / „Eine Trusteed-Seite lesen“), nicht als Seiten Ihres Shops. Die drei Checkout-Tools deklarieren jetzt ein `outputSchema` `{type:"object"}`.

### 1.3.21

- Sicherheit: die Integration „Trusteed“ erhält in einem echten Shop keine `Magento_Sales::*`-Berechtigung mehr (der Connector liest nur Katalog, Bestand und Shop-Einstellungen). `bin/magento setup:upgrade` kürzt eine bestehende Integration; ihr Token bleibt unberührt.
- Hinzugefügt: signiert ein Browser-Agent seine Navigation mit Web Bot Auth, aber nicht die letzte Anfrage, die die Bestellung auslöst, wird die verifizierte Signatur 30 Minuten in der serverseitigen Sitzung Ihres Shops gemerkt, gebunden an denselben Warenkorb. Jede Bestellung speichert eine kurze Spur der Signaturprüfung in einer neuen Spalte `trusteed_browser_signature`; führen Sie nach dem Update `bin/magento setup:upgrade` aus.
- Sicherheit: nur eine verifizierte Signatur wird gemerkt, und nichts, was der Browser sendet, kann sie erzeugen.
- Hinzugefügt: neuer Tab „Agenturen mit Zugriff“ in den Einstellungen des Panels: Sie sehen, welche Agenturen die Daten Ihres Shops einsehen können, wann jede zuletzt zugegriffen hat und deren Zugriffsprotokoll. Einen ausstehenden Zugriff können Sie bestätigen oder jederzeit entziehen.
- Hinzugefügt: „Sales by agent“: bestätigte Agentenbestellungen der letzten 30 Tage, nach Agent und Kanal. Erscheint, sobald Trusteed die Daten hat.
- Hinzugefügt: eine Auswahl der Vertrauensstufe Ihrer Regeln für Agenten sowie die Möglichkeit, einen bestimmten Agenten zu sperren oder zuzulassen.
- Geändert: Beträge der Regeln werden in der Shop-Währung statt in Cent angezeigt; der Pflichtfeld-Hinweis erscheint nur, wenn das Feld fehlt.
- Geändert: Lässt sich eine Zahl nicht messen, zeigt das Panel „nicht gemessen“ statt 0.
- Geändert: verständlichere Texte zu Agenten-Aktionen in den Belegen und in den Bildschirmen für Vertrauensstufen und Agenten.

### 1.3.20

- Neu: Unter Shops > Einstellungen > Konfiguration > Trusteed > Agentic Commerce > Store policy pages wählen Sie die Seiten, auf denen Ihr Shop seine Bedingungen, seine Datenschutzerklärung sowie die Informationen zu Rückgabe und Widerruf veröffentlicht. Das Modul teilt Trusteed deren Adressen mit; für jede leer gelassene Seite wird nichts gesendet.

Die vollständige Versionshistorie steht in [CHANGELOG.md](CHANGELOG.md) (auf Englisch).


## Support

- E-Mail: support@trusteed.xyz
- Die Support-Schaltfläche im Trusteed-Panel
- GitHub-Issues: [github.com/Trusteedxyz/agentic-commerce-magento/issues](https://github.com/Trusteedxyz/agentic-commerce-magento/issues)

## Lizenz

Open Software License 3.0 (OSL-3.0). Den vollständigen Text finden Sie in [LICENSE](LICENSE).
