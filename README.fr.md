[English](README.md) | [Español](README.es.md) | **Français** | [Deutsch](README.de.md)

# Trusteed Agentic Commerce pour Magento 2

Les agents IA sont un nouveau type d'acheteur en ligne. Avec Trusteed, le réseau qui met en relation les entreprises et les agents, ils peuvent acheter dans votre boutique selon vos conditions.

- Définissez vos règles métier : qui peut acheter, jusqu'à quel montant, quelles catégories vous ne proposez pas aux agents, des limites de prix, des niveaux de stock qui vous protègent des agents frauduleux, et plus encore.
- Recevez des reçus signés. Chaque achat qu'un agent effectue par MCP via Trusteed génère un reçu signé cryptographiquement et vérifiable, dans lequel toute modification ultérieure de son contenu est détectée. Il enregistre ce que l'agent a fait ; à lui seul, ce n'est pas une signature ni un horodatage électroniques qualifiés, il n'est donc pas une preuve de litige prête à être présentée à une banque ou à un tribunal.
- Voyez ce que font les agents : combien ils dépensent, ce qu'ils achètent et à quelle fréquence.
- Bloquez les agents qui semblent dangereux ou posent problème.
- Acceptez les paiements des agents en monnaies numériques. Le réseau Trusteed les règle via le protocole x402. Ce module ne traite pas ces paiements lui-même : votre tunnel de commande Magento reste tel qu'il est aujourd'hui. Les rails de paiement sont configurés du côté de Trusteed et remontés dans le panneau d'administration.
- Laissez les agents acheter dans votre boutique via le réseau Trusteed, qui porte l'identité, les règles et, pour les achats que les agents effectuent par MCP, le reçu. Le règlement continue de passer par vos moyens de paiement Magento existants.

## Captures d'écran

| Tableau de bord | Ventes des agents | Règles métier |
|-----------|------------|----------------|
| ![Dashboard](docs/screenshots/screenshot-02-dashboard.png) | ![Sales](docs/screenshots/screenshot-04-ventas.png) | ![Rules](docs/screenshots/screenshot-05-rules.png) |

| Agents | Règles et options | Reçus de confiance |
|--------|----------------|----------------|
| ![Agents](docs/screenshots/screenshot-06-agentes.png) | ![Rules Detail](docs/screenshots/screenshot-07-rules-detail.png) | ![Trust Receipts](docs/screenshots/screenshot-08-trust-receipts.png) |

| Assistant de configuration | Configuration de l'assistant |
|-------------|-------------|
| ![Setup](docs/screenshots/screenshot-01-setup-wizard.png) | ![Config](docs/screenshots/screenshot-03-setup-wizard-config.png) |

| Ventes IA : Liste des reçus automatisés |
|--------------------------------------------|
| ![Liste des reçus](docs/screenshots/screenshot-09-receipts-list.png) |

Chaque commande qu'un agent passe par MCP via Trusteed génère un reçu de confiance signé, répertorié sous **Trusteed → Mis ventas → Recibos de venta** avec son statut de vérification et l'URI du reçu. Depuis la liste, vous pouvez ouvrir le détail d'un reçu pour consulter ses champs et copier le JWS brut. La vérification publique autonome d'un JWS quelconque ne dispose pas encore de point de terminaison dédié. Les autres voies d'achat (ACP REST, WebMCP, paiement dans le navigateur) sont mesurées séparément. La couverture mesurée est publiée sur /status et /api/v1/health (`trust_receipt_coverage`).

## Fonctionnalités

- Point de terminaison MCP sur `/.well-known/mcp.json` : découvert automatiquement par les plateformes d'agents d'IA.
- File d'attente sortante de webhooks (outbox) : livraison fiable des commandes, expéditions et remboursements au backend de Trusteed, avec réessai et backoff automatiques.
- Vérification du jeton de l'agent : l'identité de l'agent est vérifiée à chaque requête de checkout.
- Verrou d'application (HITL) : lorsque la règle R043 du backend se déclenche, la commande est mise en attente d'une approbation humaine au lieu d'être soumise.
- Trust Receipts : chaque achat qu'un agent effectue par MCP via Trusteed génère un reçu signé avec Ed25519 ; les autres voies d'achat sont mesurées séparément.
- Tableau de bord d'administration : une SPA affichant les sessions d'agents, les ventes, les règles et l'état de santé.
- Journal d'audit : chaque interaction d'un agent est enregistrée avec son identité et le verdict.

## Documentation

Les manuels ne sont pas encore traduits en français ; les versions anglaise et espagnole sont les seules disponibles.

- [Guide d'installation](docs/INSTALLATION_GUIDE.md) ([ES](docs/INSTALLATION_GUIDE_ES.md)): prérequis, installation, connexion, vérification, dépannage
- [Guide de l'utilisateur](docs/USER_GUIDE.md) ([ES](docs/USER_GUIDE_ES.md)): utilisation quotidienne du panneau d'administration et des règles métier
- [Manuel de référence](docs/REFERENCE_MANUAL.md) ([ES](docs/REFERENCE_MANUAL_ES.md)): points de terminaison, chemins de configuration, commandes CLI, modèle de données

## Compatibilité

| Version de Magento | PHP | Statut |
|-----------------|-----|--------|
| Open Source 2.4.7 | 8.2, 8.3 | ✅ Pris en charge |
| Open Source 2.4.8 | 8.2, 8.3 | ✅ Pris en charge |
| Adobe Commerce 2.4.7 | 8.2, 8.3 | ✅ Pris en charge |
| Adobe Commerce 2.4.8 | 8.2, 8.3 | ✅ Pris en charge |

## Prérequis

- Magento Open Source ou Adobe Commerce 2.4.7+
- PHP 8.2 ou 8.3
- Un compte Trusteed ([inscrivez-vous gratuitement sur trusteed.xyz](https://trusteed.xyz))

## Installation

### Via Composer (depuis GitHub, pas encore référencé sur Packagist)

Ce paquet **n'est pas encore publié sur Packagist**, Composer ne peut donc pas le
résoudre par son seul nom. Ajoutez d'abord le dépôt au `composer.json` de votre
projet Magento :

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/Trusteedxyz/agentic-commerce-magento" }
  ]
}
```

Installez-le ensuite :

```bash
composer require trusteed/agentic-commerce-magento:^1.2
bin/magento module:enable Trusteed_AgenticCommerce
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

### Téléversement manuel

1. **Téléchargez le `.zip` installable** depuis la
   [**⬇ dernière GitHub Release**](https://github.com/Trusteedxyz/agentic-commerce-magento/releases/latest)
   Le fichier joint s'appelle `trusteed-agentic-commerce-magento-<version>.zip`.
   Toutes les versions publiées sont listées sur la [page des Releases](https://github.com/Trusteedxyz/agentic-commerce-magento/releases).
2. Extrayez-le dans `app/code/Trusteed/AgenticCommerce/`
3. Exécutez les commandes `bin/magento` ci-dessus depuis la racine de votre Magento

## Configuration

1. Connectez-vous à votre **Panneau d'administration** Magento
2. Allez dans **Trusteed → Configuración** (l'assistant de configuration)
3. Cliquez sur **Conectar con Trusteed →** et autorisez votre boutique dans la fenêtre contextuelle qui s'ouvre
4. Sélectionnez les vues de boutique que vous souhaitez exposer aux agents d'IA
5. Cliquez sur **Guardar**

### Paramètres avancés

Allez dans **Stores → Configuration → Trusteed → Agentic Commerce** :

**API Connection** (`trusteed_general/general`) :

| Paramètre | Description |
|---------|-------------|
| API Base URL | Point de terminaison du backend Trusteed, par exemple `https://api.trusteed.xyz` |
| Merchant ID | Votre identifiant de marchand |
| Integration Token | Chiffré. Authentifie cette boutique auprès de l'API Trusteed |
| Webhook Secret | Chiffré. Vérifie la signature des webhooks entrants |
| Internal HMAC Secret | Chiffré. Signe les appels internes de heartbeat et d'administration (en-têtes `X-Trusteed-Connection-Id`, `X-Trusteed-Timestamp` et `X-Trusteed-Signature`, HMAC-SHA256) ; fourni par l'équipe d'exploitation de Trusteed |
| Webhook Secret Version | À incrémenter lors de la rotation du secret de webhook |
| Connection ID | Émis par Trusteed une fois la boutique connectée ; identifie cette boutique dans la livraison des webhooks |

**Features** (`trusteed_general/features`) :

| Paramètre | Description |
|---------|-------------|
| Enable WebMCP Bridge | Injecte le pont JavaScript dans la vitrine. Désactivé automatiquement sur les thèmes Hyvä et PWA Studio |
| Enable Phase B (Embedded SPA) | Réservé à une version future. Laissez cette option désactivée, sauf indication contraire du support Trusteed |

Le comportement d'application des règles (y compris le verrou human-in-the-loop R043) ne se configure
pas ici : il est piloté par les règles que vous définissez dans **Trusteed → Mis Reglas** et par
l'instantané de règles signé que sert le backend. Les jetons d'agent sont acceptés jusqu'à une
ancienneté maximale de 330 secondes (plus une tolérance de 30 secondes sur `exp`) ; cette fenêtre est
figée dans le connecteur, ce n'est pas un paramètre.

## Pages d'administration

Après l'installation, un menu **Trusteed** apparaît dans la barre latérale de l'administration Magento. Ses libellés s'affichent en espagnol (ce sont ceux que voit le marchand), avec leur traduction française entre guillemets :

| Page | Route | Description |
|------|------|-------------|
| Inicio | `trusteed/dashboard` | Vue d'ensemble des sessions et de l'activité des agents (« Accueil ») |
| ¿Cómo va mi tienda? | `trusteed/health` | Santé de la connexion et score de confiance (« Comment va ma boutique ? ») |
| Mis ventas | `trusteed/ventas` | Commandes provenant d'agents et leurs reçus de confiance (« Mes ventes ») |
| A quién le vendo | `trusteed/agentes` | Identités des agents vues par votre boutique (« À qui je vends ») |
| Mis Reglas | `trusteed/reglas` | Règles métier appliquées au checkout (« Mes règles ») |
| Métodos de pago | `trusteed/pagos` | Rails de paiement déclarés par Trusteed (« Moyens de paiement ») |
| Seguridad | `trusteed/seguridad` | Journal d'audit et alertes d'anomalies (« Sécurité ») |
| Ajustes | `trusteed/ajustes` | Configuration du module (« Réglages ») |
| Configuración | `trusteed/setup/wizard` | Assistant de configuration : connecter ou reconnecter la boutique (« Configuration ») |

## Désinstallation

```bash
bin/magento module:disable Trusteed_AgenticCommerce
bin/magento setup:upgrade
composer remove trusteed/agentic-commerce-magento
```

Pour supprimer les tables de la base de données :

```bash
bin/magento setup:db-declaration:generate-whitelist --module-name=Trusteed_AgenticCommerce
# Then manually drop: trusteed_webhook_outbox
# And columns on sales_order: trusteed_receipt_uri, trusteed_receipt_status
```

## Le tableau de bord de préparation agentique

**Les agents me trouvent-ils ?** est une page de votre panneau d'administration
qui répond à une seule question : lorsqu'un agent d'achat IA visite votre
boutique, obtient-il ce que vous croyez qu'il obtient ?

Aucune note unique n'est affichée. Trois colonnes, jamais moyennées, car elles
répondent à des questions différentes et peuvent légitimement se contredire :

| Colonne | Ce que c'est |
| --- | --- |
| **Ce que dit un tiers** | Le verdict d'un scanner externe, cité tel quel et jamais converti dans une échelle qui serait la nôtre |
| **Ce que vous dites correspond-il à ce que vous faites ?** | 16 vérifications qui confrontent ce que votre boutique **annonce** à ce qu'elle **répond réellement**. C'est la partie qu'aucun scanner externe ne peut faire : elle exige vos identifiants |
| **Ce que nous avons vu passer** | Le trafic agentique réel sur la période choisie : quels agents sont venus, quels outils ils ont utilisés, jusqu'où ils sont allés et où ils ont échoué |

Une vérification qui n'a pas pu être faite est signalée comme **non vérifiée**,
avec son motif. Elle n'est jamais écartée en silence ni comptée comme réussie.

### Ce que vérifie chaque contrôle

| Contrôle | Ce qu'il détecte |
| --- | --- |
| C1 | Vous annoncez des outils que votre boutique ne sert pas |
| C2 | Vous annoncez un protocole de paiement dont le point de terminaison ne répond pas |
| C3 | Le prix du catalogue n'est pas le prix facturé |
| C4 | Annoncé disponible alors que ce n'est pas le cas |
| C5 | Votre politique de retour dit des choses différentes selon la source |
| C6 | Vous annoncez comme disponible quelque chose qui est désactivé |
| C7 | Des règles activées qui ne peuvent pas agir faute de données |
| C8 | Vos règles observent mais ne bloquent pas |
| C9 | La méthode d'identification que vous annoncez ne fonctionne pas |
| C10 | Un agent peut acheter n'importe quel montant sans votre confirmation |
| C11 | Le point de vente utilise des règles expirées |
| C12 | Des opérations sans reçu signé |
| C13 | Des adresses annoncées qui ne fonctionnent pas |
| C14 | Les agents voient des données périmées de votre boutique |
| C15 | Des justificatifs d'identité sur le point d'expirer |
| C16 | Le délai de livraison promis n'est pas celui que vous tenez |

Certains contrôles ont besoin de plus que vos réglages, et la page le dit au lieu
de laisser un vide :

- C3, C4, C5 et C14 nécessitent une boutique connectée. Ils comparent avec
  votre catalogue réel, et sans identifiants il n'y a rien à comparer.
- C16 nécessite des commandes livrées. Il compare ce que vous promettez à
  ce que vous avez réellement tenu, ce qui est impossible sans historique.
- Rien à comparer cette fois : C12, par exemple, n'a rien à vérifier tant
  qu'un agent n'a pas réellement finalisé un achat, et ce n'est pas un échec.

Les contrôles s'exécutent une fois par jour et la page affiche le résultat **avec
sa date**, pour que personne ne prenne le verdict d'hier pour celui d'aujourd'hui.

## Journal des modifications

### 1.3.21

- Sécurité : l'intégration « Trusteed » ne reçoit plus aucune permission `Magento_Sales::*` sur une boutique réelle (le connecteur lit uniquement le catalogue, le stock et les réglages de la boutique). `bin/magento setup:upgrade` réduit une intégration existante ; son jeton n'est pas touché.
- Ajouté : lorsqu'un agent de navigateur signe sa navigation avec Web Bot Auth mais pas la requête finale qui passe la commande, la signature vérifiée est mémorisée 30 minutes dans la session serveur de votre boutique, liée au même panier. Chaque commande conserve une courte trace de la vérification dans une nouvelle colonne `trusteed_browser_signature` ; exécutez `bin/magento setup:upgrade` après la mise à jour.
- Sécurité : seule une signature vérifiée est mémorisée, et rien de ce qu'envoie le navigateur ne peut la créer.
- Ajouté : onglet « Agences avec accès » dans les Réglages du panneau : vous voyez quelles agences peuvent consulter les données de votre boutique, quand chacune y a accédé pour la dernière fois et son journal d'accès. Vous pouvez confirmer un accès en attente ou le retirer à tout moment.
- Ajouté : « Ventes par agent » : les ventes réalisées par des agents ces 30 derniers jours, par agent et par canal. Affiché lorsque Trusteed dispose des données.
- Ajouté : un sélecteur du niveau de confiance de vos règles pour les agents, et la possibilité de bloquer ou d'autoriser un agent précis.
- Modifié : les montants des règles s'affichent dans la devise de la boutique et non en centimes ; l'avertissement de champ obligatoire n'apparaît que si le champ manque.
- Modifié : lorsqu'un chiffre ne peut pas être mesuré, le panneau affiche « non mesuré » au lieu de 0.
- Modifié : textes plus clairs pour les actions des agents dans les reçus et dans les écrans de niveaux de confiance et d'agents.

### 1.3.20

- Nouveau : dans Boutiques > Paramètres > Configuration > Trusteed > Agentic Commerce > Store policy pages, vous pouvez choisir les pages où votre boutique publie ses conditions, sa politique de confidentialité et ses informations sur les retours et la rétractation. Le module communique leurs adresses à Trusteed ; pour chaque page laissée vide, rien n'est envoyé.

L'historique complet de toutes les versions se trouve dans [CHANGELOG.md](CHANGELOG.md) (en anglais).

## Support

- E-mail de support : support@trusteed.xyz
- Issues GitHub : [github.com/Trusteedxyz/agentic-commerce-magento/issues](https://github.com/Trusteedxyz/agentic-commerce-magento/issues)

## Licence

Open Software License 3.0 (OSL-3.0). Voir [LICENSE](LICENSE) pour le texte complet.
