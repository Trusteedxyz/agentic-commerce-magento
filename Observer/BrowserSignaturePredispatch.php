<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Observer;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;
use Trusteed\AgenticCommerce\Service\BrowserAgentSignature;
use Trusteed\AgenticCommerce\Service\BrowserSignatureSessionStore;

/**
 * Punto mínimo de front (`controller_action_predispatch`): solo actúa si la petición trae las tres cabeceras
 * de firma. Una petición sin firma no verifica, no toca la sesión y no cuesta nada. Nunca lanza.
 */
class BrowserSignaturePredispatch implements ObserverInterface
{
    private const SESSION_COOKIE = 'PHPSESSID';

    public function __construct(
        private readonly RequestInterface $request,
        private readonly BrowserAgentSignature $signature,
        private readonly BrowserSignatureSessionStore $store,
        private readonly LoggerInterface $logger,
    ) {}

    public function execute(Observer $observer): void
    {
        try {
            // Orden deliberado: sin firma o sin cookie de sesión no se toca la sesión (ni se abre una nueva por petición);
            // y sin quote activo en ella no se verifica: un agente legítimo ya tiene carrito al llegar al carrito/checkout.
            if (!$this->isSigned() || !$this->hasSessionCookie() || $this->signature->mode() === 'off'
                || !$this->store->hasActiveQuote() || !$this->store->budgetAvailable()) {
                return;
            }
            $result = $this->signature->resolve(
                BrowserAgentSignature::collectHeaders($this->request),
                method_exists($this->request, 'getMethod') ? (string)$this->request->getMethod() : 'GET',
                method_exists($this->request, 'getRequestUri') ? (string)$this->request->getRequestUri() : ''
            );
            if ($result === null) {
                return;
            }
            $this->store->countAttempt();
            $this->store->record($result);
        } catch (\Throwable $e) {
            $this->logger->warning('[trusteed] early browser signature check failed: ' . get_class($e));
        }
    }

    /** Cookie de sesión PHP del navegador (nombre por defecto de Magento). Solo decide si se mira la sesión, nunca atribuye. */
    private function hasSessionCookie(): bool
    {
        if (!method_exists($this->request, 'getCookie')) {
            return false;
        }
        $v = $this->request->getCookie(self::SESSION_COOKIE, '');
        return is_string($v) && $v !== '';
    }

    private function isSigned(): bool
    {
        foreach (['Signature', 'Signature-Input', 'Signature-Agent'] as $name) {
            $v = $this->request->getHeader($name);
            if (!is_string($v) || $v === '') {
                return false;
            }
        }
        return true;
    }
}
