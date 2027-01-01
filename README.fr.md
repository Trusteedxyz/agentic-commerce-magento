[English](README.md) | [Español](README.es.md) | **Français** | [Deutsch](README.de.md)

# Trusteed Agentic Commerce pour Magento 2

Vérifiez d'abord votre boutique : <https://trusteed.xyz/en/audit> · Agences et intégrateurs : <https://trusteed.xyz/en/partners> (en anglais)

Les agents d'achat IA peuvent désormais trouver des produits et passer des commandes au nom de personnes. Ce module vous permet de décider ce qu'un agent peut faire dans votre boutique, et vous donne une preuve signée de ce qu'il a fait.

- **Vous fixez les limites.** Montants maximaux, pays, catégories et produits que les agents ne peuvent pas acheter, horaires, agents que vous autorisez ou bloquez, et achats qui attendent votre approbation.
- **Vous gardez la preuve.** Lorsqu'un agent termine un achat via le checkout MCP de Trusteed dans une boutique dont la protection est activée, Trusteed émet un reçu signé. Si le contenu est modifié ensuite, la vérification de la signature échoue.
- **Vous voyez ce que font les agents.** Quels agents sont venus, ce que vos règles ont décidé et ce qu'ils ont acheté.

Trusteed ne touche jamais à votre argent ni aux numéros de carte. Le module ne traite pas les paiements : le checkout et les moyens de paiement de votre Magento restent tels quels. Trusteed ne vérifie ni l'identité ni l'âge des acheteurs ni des personnes derrière les agents.

**Statut :** l'intégration Magento fait partie du programme des commerçants fondateurs de Trusteed, avec une prise en main guidée gratuite (« Avec accompagnement »). Nous la mettons en place avec vous.

## Contenu du module

### Contrôle

| Fonction | Où | Remarques |
|----------|----|-----------|
| **Règles métier au checkout.** Avant que Magento crée la commande, le module demande à Trusteed de vérifier vos règles ; une commande bloquée par une règle n'est pas créée. | Trusteed → My rules | Vous choisissez les règles actives |
| **Approbation avant paiement.** Une règle peut mettre en pause l'achat d'un agent jusqu'à ce que vous l'approuviez ou le refusiez. | Trusteed → My sales → To approve | S'applique une fois la règle activée |
| **Jusqu'où va un agent.** Choisissez un palier : *Quote without charging*, *Purchase with approval* ou *Delegated purchase*. Vous pouvez revenir en arrière à tout moment et vos limites sont conservées. | Trusteed → My rules | Le panneau marque chaque palier Disponible, Avec accompagnement ou Prévu |
| **Autoriser ou bloquer des agents précis**, et activer ou désactiver les achats en tant qu'invité. | Trusteed → My rules / Agents | |
| **Ce que les agents peuvent voir.** Produits et catégories ont le réglage *Visible to Agents*. | Catalogue → produit ou catégorie | Visible par défaut |
| **Quels outils votre boutique propose aux agents.** | Trusteed → Settings | Ensemble de base tant que vous n'enregistrez pas de liste |

Une panne de Trusteed ne bloque pas vos acheteurs humains. Si notre service ne répond pas, les règles de toute la boutique qui s'appliquent à tous (montant maximal, pays, horaires et similaires) continuent de s'exécuter dans Magento, sur le dernier instantané de règles vérifié. Dans ce cas, les achats d'agents sont arrêtés par défaut.

### Preuve

| Fonction | Où |
|----------|----|
| **Activate my protection.** Crée la clé avec laquelle Trusteed signe les reçus de votre boutique. Rien ne l'active à votre place. | Trusteed → Home |
| **Reçus signés** pour les achats que les agents terminent via le checkout MCP de Trusteed : avec leur statut, lisibles champ par champ et téléchargeables en ZIP. | Trusteed → My sales → AI Sales |
| **Vérifiez vous-même un reçu.** Les vérificateurs open source de Trusteed contrôlent un reçu hors ligne : `@trusteed/verifier` (npm) et `trusteed-verifier` (PyPI). | En dehors de Magento |
| **Journal d'audit** de l'activité des agents et des changements de sécurité. | Trusteed → My sales → Audit |

Un reçu est un enregistrement signé de ce qui s'est passé et de ce que vos règles ont décidé. À lui seul, il ne prouve pas le paiement ni qui a raison dans un litige, et ce n'est pas une signature ni un horodatage électroniques qualifiés. Les autres voies d'achat (ACP REST, WebMCP, paiement dans le navigateur) sont mesurées séparément.

### Visibilité

- **Trust :** le score de confiance de votre boutique et la prochaine étape pour l'améliorer.
- **Can AI agents buy here?** (onglet dans Trust) : ce que dit un scanner externe, si ce que votre boutique annonce correspond à ce qu'elle répond réellement, et quels agents l'ont visitée. Trois colonnes distinctes, jamais une note moyenne ; un contrôle qui n'a pas pu s'exécuter le dit et en donne la raison.
- **Sales by agent** (nom dans le panneau) : commandes d'agents confirmées sur les 30 derniers jours, par agent et par canal.
- **Agencies with access** (Settings) : quelle agence peut voir les données de votre boutique, quand elle l'a fait pour la dernière fois, et un bouton pour confirmer ou retirer cet accès.
- **Payment methods :** les moyens de paiement que Trusteed signale pour votre boutique. Les paiements en monnaie numérique via x402 sont en test (sans argent réel).

### Découverte

Une fois connectée, votre boutique publie sur son propre domaine :

- `/.well-known/mcp.json` : un manifeste signé avec l'identité et les capacités de votre boutique. Il ne liste pas encore de points d'accès, et c'est un document de découverte, pas le point d'accès MCP lui-même.
- `/.well-known/ucp` : le profil UCP de votre boutique, généré par Trusteed. Le module le relaie depuis votre domaine (HTTP 200, en cache 5 minutes) ; seulement si Trusteed ne répond pas ou renvoie une erreur et qu'il n'y a pas de copie récente, il redirige (302) vers Trusteed.
- `/.well-known/agent-card.json` : l'agent card de votre boutique, générée par Trusteed. Le module vérifie qu'il s'agit d'un objet JSON et la sert sans modification, et en garde une copie dans le cache de Magento pendant 5 minutes (un échec, 1 minute). Si Trusteed ne répond pas, renvoie une erreur ou ne connaît pas la boutique, le module répond un 404 JSON (`agent_card_unavailable`). Tant que la boutique n'est pas connectée, le module ne la sert pas et la page 404 habituelle de Magento s'affiche.
- `/llms.txt` : un court texte, servi par le module, qui renvoie vers les trois documents ci-dessus et vers la skill d'achat de Trusteed, et ne mentionne WebMCP que si vous l'avez activé. Tant que la boutique n'est pas connectée, le module ne répond pas. Un fichier physique `pub/llms.txt` a priorité sur celui du module.
- `/nlweb/products` : votre catalogue visible par les agents sous forme de données structurées.

### Optionnel, pour les agents de navigateur

Dans **Boutiques → Configuration → Trusteed → Agentic Commerce → Features** :

| Réglage | Ce qu'il fait | Par défaut |
|---------|---------------|------------|
| Browser agent signature (Web Bot Auth) | Vérifie la signature des agents de navigateur (RFC 9421). *Observe* vérifie et journalise ; *Enforce* traite en plus la commande comme passée par cet agent vérifié. | Observe |
| WebMCP checkout tools | Permet à un agent de navigateur de lire et remplir le checkout. Il ne passe jamais la commande : c'est l'acheteur qui confirme. | Désactivé |
| Enable WebMCP Bridge | Ajoute le script passerelle dans la boutique : un agent de navigateur peut chercher dans le catalogue et gérer un panier invité. Ce panier est indépendant de celui de la boutique : l'acheteur doit ajouter ou vérifier les articles dans la boutique avant de payer. Il ne passe jamais la commande : l'acheteur confirme dans le checkout de la boutique. L'API REST publique propre à Magento (`/V1/guest-carts/…`) existe avec ou sans ce module et il ne la modifie pas. Désactivé automatiquement sur les thèmes Hyvä et PWA Studio : le correctif n'écrit que la valeur de la portée par défaut, à l'installation ou à l'enregistrement de l'assistant, et un `1` enregistré au niveau du site web la remplace. Limites : les produits avec options (configurables) ne peuvent pas être ajoutés (Magento répond 400) ; `search` nécessite GraphQL activé ; les outils ne sont enregistrés que si le navigateur expose `toolManager` ou `navigator.modelContext` ; ce n'est pas la passerelle commune 0.3.x (pas d'outils réseau, pas de skill de guide d'achat) ; boutique connectée, le `/llms.txt` du module masque une page CMS ou une réécriture d'URL à ce chemin. | Désactivé |

## Guide vidéo

[![Guide vidéo : installer et configurer Trusteed pour Magento 2](https://img.youtube.com/vi/VoVc5h3S7PU/maxresdefault.jpg)](https://youtu.be/VoVc5h3S7PU)

**[Voir le screencast](https://youtu.be/VoVc5h3S7PU)** : installation et configuration du module 1.3.16, environ 6 minutes. Certains noms de menu ont changé depuis ; suivez les étapes ci-dessous.

## Documentation

Les guides ci-dessous ont été écrits pour la 1.2 ; certains noms de menu diffèrent.

- [Guide d'installation](docs/INSTALLATION_GUIDE.md) ([ES](docs/INSTALLATION_GUIDE_ES.md)) : prérequis, installation, connexion, vérification, dépannage.
- [Guide utilisateur](docs/USER_GUIDE.md) ([ES](docs/USER_GUIDE_ES.md)) : utilisation quotidienne du panneau d'administration et des règles métier.
- [Manuel de référence](docs/REFERENCE_MANUAL.md) ([ES](docs/REFERENCE_MANUAL_ES.md)) : endpoints, chemins de configuration, commandes CLI, modèle de données.
- [CHANGELOG.md](CHANGELOG.md) : ce qui a changé dans chaque version (en anglais).

## Prérequis

- Magento Open Source ou Adobe Commerce 2.4.7 ou ultérieur (tel que déclaré par le module)
- PHP 8.2 ou ultérieur (le guide d'installation indique PHP 8.2 et 8.3 avec Magento 2.4.7 et 2.4.8)
- Extensions PHP `curl`, `json`, `openssl` et `sodium`
- Le cron de Magento en marche : les commandes sont transmises à Trusteed depuis une file d'attente chaque minute
- Un compte Trusteed, créé lors de la connexion de la boutique

## Installation

### Via Composer (depuis GitHub)

Ajoutez le dépôt au `composer.json` de votre projet Magento pour que Composer installe le paquet directement depuis GitHub :

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/Trusteedxyz/agentic-commerce-magento" }
  ]
}
```

Puis installez-le :

```bash
composer require trusteed/agentic-commerce-magento:^1.3
bin/magento module:enable Trusteed_AgenticCommerce
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

### Téléversement manuel

1. **Téléchargez le `.zip` installable** depuis la [**⬇ dernière release GitHub**](https://github.com/Trusteedxyz/agentic-commerce-magento/releases/latest). Le fichier joint s'appelle `trusteed-agentic-commerce-magento-<version>.zip`. Toutes les versions publiées figurent sur la [page des Releases](https://github.com/Trusteedxyz/agentic-commerce-magento/releases).
2. Extrayez-le dans `app/code/Trusteed/AgenticCommerce/`
3. Exécutez les commandes `bin/magento` ci-dessus depuis la racine de votre Magento

## Mise à jour

```bash
composer update trusteed/agentic-commerce-magento
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

**Avant de déployer, depuis la racine de Magento, supprimez les fichiers publiés du module** : `find pub/static var/view_preprocessed -type d -name Trusteed_AgenticCommerce -prune -exec rm -rf {} +`. Magento n’écrase pas un fichier déjà publié, même avec `-f`.

Après la mise à jour, exécutez `bin/magento setup:upgrade && bin/magento setup:di:compile`, puis `bin/magento cache:flush`. En mode production, exécutez aussi `bin/magento setup:static-content:deploy -f` avant `cache:flush` ; sans cela, l'ancien script passerelle (0.2.0, qui pouvait passer des commandes sans confirmation de l'acheteur) reste dans `pub/static`. En mode développeur, supprimez d'abord `generated/code/Trusteed/AgenticCommerce` (l'intercepteur généré du routeur a changé).

Si vous aviez activé « Enable WebMCP Bridge » dans une version antérieure (alors sans effet), la passerelle se met à fonctionner après cette mise à jour : vérifiez le réglage.

**Si vous venez de la 1.3.20 ou d'une version antérieure, `bin/magento setup:upgrade` est obligatoire.** Il ajoute une colonne à la table des commandes et réduit les permissions de l'intégration « Trusteed » (catalogue, stock et réglages de la boutique uniquement ; son jeton n'est pas touché).

## Connecter votre boutique

1. Dans l'admin Magento, ouvrez **Trusteed → Connect your store**.
2. Cliquez sur **Connect with Trusteed →** et autorisez votre boutique dans la fenêtre qui s'ouvre.
3. Sélectionnez les vues de boutique à exposer aux agents IA et cliquez sur **Save Configuration**.
4. Allez dans **Trusteed → Home** et cliquez sur **Activate my protection**. Sans cette étape, il n'y a pas de clé pour signer vos reçus.
5. Optionnel : dans **Boutiques → Configuration → Trusteed → Agentic Commerce → Store policy pages**, choisissez vos pages de conditions, de confidentialité et de retours. Trusteed ne reçoit que l'adresse de chaque page choisie.
6. Ouvrez **Trusteed → My rules** et activez les règles souhaitées.

Si la connexion n'a pas abouti, l'admin affiche un avis : vos règles ne sont pas appliquées tant qu'elle n'est pas terminée.

### Paramètres avancés

**Boutiques → Configuration → Trusteed → Agentic Commerce → API Connection** contient les données de connexion que le module renseigne lors de la connexion : URL de base de l'API, ID de commerçant, jeton d'intégration et secret de webhook (tous deux chiffrés), version du secret de webhook et ID de connexion. Il existe aussi une « Legacy internal key » optionnelle : elle n'est pas nécessaire, car le module signe ses appels internes avec une clé dérivée de votre connexion ; elle n'est conservée que comme solution de repli pour les boutiques qui en avaient déjà une. Laissez « Enable Phase B » désactivé : il est réservé.

Le module accepte un jeton d'agent au plus 300 secondes après son émission ; une marge de 30 secondes absorbe les écarts d'horloge sur les heures d'expiration et d'émission. Chaque jeton ne peut être utilisé qu'une fois. Cette fenêtre est fixe dans le connecteur ; ce n'est pas un réglage.

## Pages d'administration

Après l'installation, un menu **Trusteed** apparaît dans la barre latérale de l'admin Magento :

| Page | Description |
|------|-------------|
| Home | Aperçu de l'activité des agents et bouton **Activate my protection** |
| My sales | Commandes, reçus signés (AI Sales), clés, journal d'audit et achats en attente d'approbation |
| Agents | Agents vus par votre boutique et achats en tant qu'invité |
| My rules | Règles métier appliquées au checkout et jusqu'où va un agent |
| Payment methods | Moyens de paiement signalés par Trusteed |
| Trust | Score de confiance, prochaine étape et onglet **Can AI agents buy here?** |
| Settings | Outils proposés par votre boutique, agences avec accès, checkout et WebMCP |
| Connect your store | Connecter ou reconnecter la boutique |

## Ce que le module envoie à Trusteed

- À chaque checkout, avant que Magento crée la commande (acheteurs et agents) : montant total du panier et devise, lignes (ID produit, SKU, quantité, prix unitaire), catégories, codes promo, pays de facturation et de livraison, code du moyen de paiement et niveau de stock, afin que vos règles puissent décider. Ni nom, ni e-mail, ni adresse postale.
- Les changements de statut des commandes (numéro de commande, montant total, statut et état ; pour les commandes d'agent, l'agent et le canal). L'e-mail du client n'est pas envoyé.
- Les expéditions et les remboursements.
- Les paiements échoués et les codes promo refusés, pour les règles anti-abus. Aucun numéro de carte n'est envoyé.
- Les adresses des pages de politiques que vous choisissez, le cas échéant.
- Un signal de vie qui indique le retard de la file de commandes et, chaque heure, un rapport des signaux de panier que fournit votre installation.
- Via l'intégration « Trusteed » que vous autorisez, Trusteed lit votre catalogue, votre stock et les réglages de la boutique.
- Un avis lorsque le module est installé (versions de Magento et du module) ou désinstallé, et les messages de support que vous envoyez depuis le panneau.

## Ligne de commande

| Commande | Ce qu'elle fait |
|----------|-----------------|
| `bin/magento trusteed:check-webserver` | Vérifie que votre serveur web sert correctement `/.well-known/mcp.json` |
| `bin/magento trusteed:webhook:status` | Affiche la file de livraison des commandes |

## Désinstallation

```bash
bin/magento module:uninstall Trusteed_AgenticCommerce
```

Cela prévient aussi Trusteed, et votre boutique sort de l'annuaire public. Supprimez aussi l'intégration « Trusteed » dans System → Integrations pour révoquer son accès. Supprimer les fichiers à la main, ou `module:disable` suivi de `composer remove`, ne peut pas envoyer cet avis.

Pour supprimer aussi les données du module, supprimez la table `trusteed_webhook_outbox`, les colonnes `trusteed_receipt_uri`, `trusteed_receipt_status` et `trusteed_browser_signature` de `sales_order`, ainsi que l'attribut de produit et de catégorie `is_agentic_visible`.

## Can AI agents buy here?

Cet onglet de **Trust** répond à une question : lorsqu'un agent d'achat IA visite votre boutique, reçoit-il ce que vous croyez qu'il reçoit ? Il n'affiche jamais une note unique. Trois colonnes, jamais moyennées, car elles répondent à des questions différentes et peuvent légitimement diverger :

| Colonne | Ce que c'est |
|---------|--------------|
| **Ce que disent les autres** | Le verdict d'un scanner externe, cité tel quel et jamais converti dans une échelle à nous |
| **Ce que vous promettez et ce que vous faites** | Des contrôles qui confrontent ce que votre boutique *annonce* à ce qu'elle *répond réellement*. C'est ce qu'aucun scanner externe ne peut faire : il faut votre boutique connectée |
| **Ce que nous avons vu** | Le trafic réel d'agents sur la fenêtre choisie : quels agents sont arrivés, quels outils ils ont utilisés, jusqu'où ils sont allés et où ils ont échoué |

Un contrôle qui n'a pas pu s'exécuter est signalé comme **non vérifié**, avec la raison. Il n'est jamais écarté en silence ni compté comme réussi. Certains contrôles nécessitent votre boutique connectée, des commandes livrées ou un achat d'agent déjà effectué ; la page l'indique au lieu de laisser un vide. L'analyse externe est demandée une fois par jour, et chaque résultat affiche sa date. Le détail de chaque contrôle figure dans le [Guide utilisateur](docs/USER_GUIDE.md).

## Journal des modifications

### 1.3.27

- **Sécurité : vérifiez votre boutique si vous êtes passé depuis la 1.3.23 ou antérieure** avec `setup:upgrade --keep-generated` ou seulement `setup:static-content:deploy -f` : elle sert peut-être encore l’ancienne passerelle WebMCP, qui pouvait passer des commandes sans confirmation de l’acheteur (uniquement avec « Enable WebMCP Bridge » activé). Après la mise à jour, depuis la racine de Magento, exécutez `find pub/static -name webmcp-bridge.min.js -exec sha256sum {} +` ; si une ligne ne commence **pas** par `78a6601200a9`, c’est un ancien script : supprimez les fichiers publiés du module, déployez et videz le cache (commandes ci-dessous).
- Le panneau du module ne crée plus de variables JavaScript globales dans la page d’administration, où elles pouvaient entrer en conflit avec d’autres scripts et laisser le panneau vide.
- Corrigé : le panneau du module et les scripts WebMCP de la vitrine, que les versions précédentes ont publiés dans un état ancien. Les compteurs indiquent que des achats ont nécessité une approbation ; la suppression des identifiants de paiement enregistrés demande confirmation ; les outils WebMCP de paiement (désactivés par défaut) s’enregistrent désormais correctement.
- Ajouté : colonne « Nom déclaré » des agents dans les ventes et les agents invités (déclaré par l’agent, non vérifié par Trusteed).
- **Après la mise à jour, depuis la racine de Magento, supprimez les fichiers publiés du module (`find pub/static var/view_preprocessed -type d -name Trusteed_AgenticCommerce -prune -exec rm -rf {} +`), en mode production exécutez `bin/magento setup:static-content:deploy -f`, puis `bin/magento cache:flush`** ; le déploiement seul ne les écrase pas et l’ancien JavaScript continue d’être servi. Aucun changement de base de données.

### 1.3.26

- Empaquetage uniquement : l'archive Composer n'inclut plus les tests ni la configuration CI. Aucun changement de code ni de base de données.

### 1.3.25

- Ajouté : `/.well-known/agent-card.json` est désormais servi par le module : l'agent card de Trusteed pour votre boutique, vérifiée comme objet JSON et servie sans modification. Elle est mise en cache sur le serveur (fiche valide 5 minutes, échec 1 minute ; une query string ne la contourne pas), de sorte que la route ne peut pas faire appeler l'API de Trusteed à chaque requête. Si Trusteed ne répond pas, renvoie une erreur ou ne connaît pas la boutique, le module répond un 404 JSON (`agent_card_unavailable`), jamais du HTML ni un 500 ; si le module n'est pas connecté, la page 404 habituelle de Magento s'affiche. `/llms.txt` y renvoie désormais, et les snippets du serveur web et le guide listent la route.
- Tests : les cinq classes de tests de conformité que la CI excluait s'exécutent désormais en CI, et un test de transport HTTPS réel couvre les redirections, la vérification du certificat, la taille, le délai maximal et les en-têtes de signature. Suite unitaire : 882 tests, 3344 assertions sous PHP 8.2 et 8.3. `setup:di:compile` complet en mode production : sans erreur sur Magento 2.4.7-p4 avec PHP 8.3.
- Essayée sur une boutique de démonstration (Magento 2.4.7-p4, PHP 8.3, mode developer) : la fiche servie est identique, octet pour octet, à celle de l'API ; 30 requêtes avec la fiche en cache font 0 appel à l'API et 10 avec un cache vide en font 1 ; les échecs essayés répondent 404 avec un seul avertissement ; le retour à la 1.3.24 laisse les mêmes fichiers et les mêmes statuts HTTP. Non mesuré : mode production, trafic réel, un achat, Magento 2.4.8, Adobe Commerce.
- Depuis la 1.3.24, aucune modification de base de données : `setup:upgrade` n'est pas nécessaire (depuis la 1.3.20 ou antérieure, il l'est toujours). En mode production, exécutez `bin/magento setup:di:compile`, puis `bin/magento cache:flush` ; en mode developer, supprimez d'abord `generated/code/Trusteed/AgenticCommerce`. Cette version ne corrige rien d'autre. Détail complet dans `CHANGELOG.md`.

### 1.3.24

- Sécurité : script du pont WebMCP 0.2.2. `window.WebMCP.checkout` ne passe plus de commandes (le script 0.2.0 le faisait, sans confirmation de l'acheteur) ; il n'envoie aucune requête et répond `requires_buyer_confirmation` avec l'URL du checkout de la boutique. Le pont ne s'exécute que si « Enable WebMCP Bridge » est activé.
- Corrigé : le pont WebMCP est maintenant imprimé sur les pages de la boutique (il ne l'était jamais) ; `search` fonctionne pour les invités via GraphQL anonyme (GraphQL doit être activé) ; `estimateShipping` accepte `{shippingAddress}` et valide l'adresse ; les résultats de `search` incluent `type`. Les outils sont aussi enregistrés dans `window.toolManager` ou `navigator.modelContext` lorsque le navigateur les expose.
- Corrigé : de la 1.3.6 à la 1.3.23, `bin/magento setup:di:compile` échouait sur toutes les boutiques avec le module, quelle que soit la configuration, car `Controller/Webmcp/Checkout.php` importait une interface depuis un namespace qui n'existe pas. Si votre boutique fonctionne en mode production, passez à la 1.3.24. Mesuré sur Magento 2.4.7 : la compilation complète échoue avec la 1.3.23 et se termine avec la 1.3.24. Le même import faisait répondre `POST /trusteed/webmcp/checkout/` en HTTP 500 au lieu de 404.
- Corrigé : l'avis d'administration « enforcement not provisioned » est maintenant enregistré pour la zone d'administration (il l'était là où cette zone ne le lit pas).
- Ajouté : `/llms.txt` servi par le module, avec des liens vers `/.well-known/mcp.json`, `/.well-known/ucp` et la skill d'achat de Trusteed.
- Aucune modification de base de données. Après la mise à jour, exécutez `bin/magento setup:upgrade && bin/magento setup:di:compile`, puis `bin/magento cache:flush`. En mode production, exécutez `bin/magento setup:static-content:deploy -f` avant `cache:flush` ; en mode developer, supprimez d'abord `generated/code/Trusteed/AgenticCommerce`. Détail complet dans `CHANGELOG.md`.

### 1.3.23

- Documentation : les guides utilisateur, d'installation et de référence (EN et ES) décrivent désormais ce que fait le module. Ils ne décrivent plus de menu « Trust Receipts », de vérificateur de reçus ni de badge de reçu sur la page de commande : le module n'inclut rien de tout cela. Les reçus n'existent que pour les achats effectués via le checkout MCP de Trusteed, protection activée ; les paiements x402 sont en test (sans argent réel).
- Corrigé : `etc/db_schema_whitelist.json` recense l'index que Magento crée réellement pour `(status, next_attempt_at, created_at)`.
- Aucune modification de base de données dans cette version. Depuis la 1.3.20 ou antérieure : exécutez `bin/magento setup:upgrade`. En mode production, exécutez `bin/magento setup:static-content:deploy` et `bin/magento cache:flush` pour que les nouveaux textes du panneau apparaissent.

### 1.3.22

- Modifié : le script d'outils de checkout inclus dans le module enregistre les outils dans `window.toolManager` lorsque le navigateur l'expose, et dans `modelContext` sinon. Rien ne change si « Outils de checkout WebMCP » (dans l'admin : « WebMCP checkout tools ») est désactivé.
- Aucune modification de base de données dans cette version. Depuis la 1.3.20 ou antérieure : exécutez `bin/magento setup:upgrade` après la mise à jour.
- Modifié (panneau) : `get_site_map` et `get_page_content` sont désormais présentés comme de la documentation Trusteed (« Consulter le plan du site Trusteed » / « Lire une page Trusteed »), et non comme des pages de votre boutique. Les trois outils de checkout déclarent désormais un `outputSchema` `{type:"object"}`.

### 1.3.21

- Sécurité : l'intégration « Trusteed » ne reçoit plus aucune permission `Magento_Sales::*` sur une boutique réelle (le connecteur lit uniquement le catalogue, le stock et les réglages de la boutique). `bin/magento setup:upgrade` réduit une intégration existante ; son jeton n'est pas touché.
- Ajouté : lorsqu'un agent de navigateur signe sa navigation avec Web Bot Auth mais pas la requête finale qui passe la commande, la signature vérifiée est mémorisée 30 minutes dans la session serveur de votre boutique, liée au même panier. Chaque commande conserve une courte trace de la vérification dans une nouvelle colonne `trusteed_browser_signature` ; exécutez `bin/magento setup:upgrade` après la mise à jour.
- Sécurité : seule une signature vérifiée est mémorisée, et rien de ce qu'envoie le navigateur ne peut la créer.
- Ajouté : onglet « Agences avec accès » dans les Réglages du panneau : vous voyez quelles agences peuvent consulter les données de votre boutique, quand chacune y a accédé pour la dernière fois et son journal d'accès. Vous pouvez confirmer un accès en attente ou le retirer à tout moment.
- Ajouté : « Sales by agent » : commandes d'agents confirmées sur les 30 derniers jours, par agent et par canal. Affiché lorsque Trusteed dispose des données.
- Ajouté : un sélecteur du niveau de confiance de vos règles pour les agents, et la possibilité de bloquer ou d'autoriser un agent précis.
- Modifié : les montants des règles s'affichent dans la devise de la boutique et non en centimes ; l'avertissement de champ obligatoire n'apparaît que si le champ manque.
- Modifié : lorsqu'un chiffre ne peut pas être mesuré, le panneau affiche « non mesuré » au lieu de 0.
- Modifié : textes plus clairs pour les actions des agents dans les reçus et dans les écrans de niveaux de confiance et d'agents.

### 1.3.20

- Nouveau : dans Boutiques > Paramètres > Configuration > Trusteed > Agentic Commerce > Store policy pages, vous pouvez choisir les pages où votre boutique publie ses conditions, sa politique de confidentialité et ses informations sur les retours et la rétractation. Le module communique leurs adresses à Trusteed ; pour chaque page laissée vide, rien n'est envoyé.

L'historique complet de toutes les versions se trouve dans [CHANGELOG.md](CHANGELOG.md) (en anglais).


## Support

- E-mail : support@trusteed.xyz
- Le bouton de support dans le panneau Trusteed
- Issues GitHub : [github.com/Trusteedxyz/agentic-commerce-magento/issues](https://github.com/Trusteedxyz/agentic-commerce-magento/issues)

## Licence

Open Software License 3.0 (OSL-3.0). Voir [LICENSE](LICENSE) pour le texte complet.
