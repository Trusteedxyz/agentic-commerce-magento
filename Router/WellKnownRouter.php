<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Router;

use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\RouterInterface;
use Magento\Store\Model\ScopeInterface;
use Trusteed\AgenticCommerce\Controller\Wellknown\AgentCard;
use Trusteed\AgenticCommerce\Controller\Wellknown\LlmsTxt;
use Trusteed\AgenticCommerce\Controller\Wellknown\McpManifest;
use Trusteed\AgenticCommerce\Controller\Wellknown\UcpProfile;

/**
 * Custom router matching /.well-known/mcp.json, /.well-known/ucp,
 * /.well-known/agent-card.json and /llms.txt. The last two are left to the normal 404 / CMS while the store
 * has no merchant_id (not connected).
 *
 * Serves the identical signed manifest payload regardless of which
 * configured store-view domain receives the request (clarification Q1).
 *
 * Registered with sortOrder=10 in etc/frontend/di.xml so it runs
 * before the standard Magento router chain. Returns the target action
 * directly instead of forwarding: a Forward leaves the request pathInfo
 * unchanged, so this router would re-match every routing iteration and
 * trip the front controller's 100-iteration loop guard.
 */
class WellKnownRouter implements RouterInterface
{
    private const WELL_KNOWN_PATH = '/.well-known/mcp.json';
    private const CONFIG_PATH_MERCHANT_ID = 'trusteed_general/general/merchant_id';
    private const UCP_PROFILE_PATH = '/.well-known/ucp';

    /** @var array<string, class-string> Path → controller action class. */
    private const ROUTES = [
        self::WELL_KNOWN_PATH => McpManifest::class,
        self::UCP_PROFILE_PATH => UcpProfile::class,
        '/.well-known/agent-card.json' => AgentCard::class,
        '/llms.txt' => LlmsTxt::class,
    ];

    public function __construct(
        private readonly ActionFactory $actionFactory,
        private readonly ScopeConfigInterface $scopeConfig,
    ) {}

    public function match(RequestInterface $request): ?ActionInterface
    {
        $pathInfo = $request->getPathInfo();

        if (!isset(self::ROUTES[$pathInfo])) {
            return null;
        }

        // Not connected: leave /llms.txt and the agent card to the CMS / 404 / a rewrite instead of shadowing it with a 404.
        if (
            in_array(self::ROUTES[$pathInfo], [LlmsTxt::class, AgentCard::class], true)
            && trim((string)$this->scopeConfig->getValue(self::CONFIG_PATH_MERCHANT_ID, ScopeInterface::SCOPE_STORE)) === ''
        ) {
            return null;
        }

        $request->setModuleName('nlweb')
            ->setControllerName('wellknown')
            ->setActionName('mcpmanifest');

        return $this->actionFactory->create(self::ROUTES[$pathInfo]);
    }
}
