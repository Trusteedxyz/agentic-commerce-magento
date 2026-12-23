<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Controller\Wellknown;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Magento\Store\Model\ScopeInterface;
use Trusteed\AgenticCommerce\Model\Discovery\AgentCardRelay;
use Trusteed\AgenticCommerce\Model\Security\ApiBaseUrlValidator;

/**
 * `/.well-known/agent-card.json`: serves, byte for byte, the agent card the central API generates for this store:
 *
 *   {api_base}/.well-known/agent-card.json?store={merchant_id}
 *
 * The module checks that the answer is a JSON object and serves it without modifying it, so its signature stays
 * valid. {@see AgentCardRelay} caches it (valid 300 s, failure 60 s) so the route cannot be used to flood the API.
 * Any failure answers a JSON 404, never HTML; neither the merchant id nor the host is echoed in the body.
 */
class AgentCard implements HttpGetActionInterface
{
    private const CONFIG_PATH_MERCHANT_ID = 'trusteed_general/general/merchant_id';
    private const CONFIG_PATH_API_BASE = 'trusteed_general/general/api_base_url';
    private const DEFAULT_API_BASE = 'https://api.trusteed.xyz';

    public function __construct(
        private readonly RawFactory $rawFactory,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ApiBaseUrlValidator $urlValidator,
        private readonly AgentCardRelay $relay,
    ) {}

    public function execute(): Raw
    {
        $merchantId = trim((string)$this->scopeConfig->getValue(
            self::CONFIG_PATH_MERCHANT_ID,
            ScopeInterface::SCOPE_STORE
        ));
        if ($merchantId === '') {
            return $this->unavailable();
        }

        $apiBase = rtrim(trim((string)$this->scopeConfig->getValue(
            self::CONFIG_PATH_API_BASE,
            ScopeInterface::SCOPE_STORE
        )) ?: self::DEFAULT_API_BASE, '/');

        $card = $this->relay->fetch($apiBase, $merchantId, $this->urlValidator->isAuthorized($apiBase)['authorized']);
        if (!$card['ok']) {
            return $this->unavailable($card['transient']);
        }

        $result = $this->rawFactory->create();
        $result->setHttpResponseCode(200);
        $this->commonHeaders($result, AgentCardRelay::TTL_OK);
        foreach ($card['headers'] as $name => $value) {
            $result->setHeader($name, $value, true);
        }
        $result->setContents($card['body']);
        return $result;
    }

    /** A transient failure (another request is filling the cache) must not be cached by anyone downstream. */
    private function unavailable(bool $transient = false): Raw
    {
        $result = $this->rawFactory->create();
        $result->setHttpResponseCode(404);
        $this->commonHeaders($result, AgentCardRelay::TTL_ERROR);
        if ($transient) {
            $result->setHeader('Cache-Control', 'no-store', true);
        }
        $result->setContents('{"error":"agent_card_unavailable"}');
        return $result;
    }

    private function commonHeaders(Raw $result, int $maxAge): void
    {
        $result->setHeader('Content-Type', 'application/json', true);
        $result->setHeader('X-Content-Type-Options', 'nosniff', true);
        $result->setHeader('Access-Control-Allow-Origin', '*', true);
        $result->setHeader('Cache-Control', 'public, max-age=' . $maxAge, true);
    }
}
