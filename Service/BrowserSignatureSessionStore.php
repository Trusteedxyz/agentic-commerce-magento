<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Service;

use Magento\Checkout\Model\Session as CheckoutSession;
use Psr\Log\LoggerInterface;

/**
 * Atribución de una firma RFC 9421 / Web Bot Auth verificada en una petición ANTERIOR de la misma sesión.
 *
 * Un agente de navegador suele firmar la navegación y no la petición final que crea el pedido. Aquí se
 * guarda el resultado `verified` en la sesión de checkout DEL SERVIDOR (ligada a un id de sesión opaco);
 * jamás en una cookie, cabecera o campo que controle el cliente. Solo se lee de esa sesión.
 *
 * Reglas: solo `verified` se guarda; `spoofed` borra lo guardado; `unverified`/`error`/`skipped` no tocan nada;
 * otro agente verificado sustituye; TTL de 30 min; ligada al id del quote (una entrada sin quote no se reutiliza).
 */
class BrowserSignatureSessionStore
{
    public const SOURCE_ORDER   = 'order_request';
    public const SOURCE_EARLIER = 'earlier_request_in_session';

    /** Vida de una atribución guardada, desde la verificación. */
    public const SESSION_TTL_SECONDS = 1800;
    /** Verificaciones contra la API por sesión y ventana: acota el coste de quien envía cabeceras de firma en bucle. */
    public const MAX_VERIFICATIONS = 10;
    public const WINDOW_SECONDS    = 600;

    private const KEY        = 'trusteed_browser_signature';
    private const BUDGET_KEY = 'trusteed_browser_signature_budget';

    private \Closure $clock;

    public function __construct(
        private readonly CheckoutSession $session,
        private readonly LoggerInterface $logger,
        ?\Closure $clock = null,
    ) {
        $this->clock = $clock ?? static fn (): int => time();
    }

    /** ¿La sesión (ya existente) tiene un quote activo? Lee, no escribe. */
    public function hasActiveQuote(): bool
    {
        return $this->currentQuoteId() !== null;
    }

    public function budgetAvailable(): bool
    {
        $b = $this->session->getData(self::BUDGET_KEY);
        if (!is_array($b) || $this->now() - (int)($b['start'] ?? 0) >= self::WINDOW_SECONDS) {
            return true;
        }
        return (int)($b['count'] ?? 0) < self::MAX_VERIFICATIONS;
    }

    /** Cuenta un intento de verificación (hubo llamada a la API, con cualquier resultado). */
    public function countAttempt(): void
    {
        $b   = $this->session->getData(self::BUDGET_KEY);
        $now = $this->now();
        $b   = is_array($b) && $now - (int)($b['start'] ?? 0) < self::WINDOW_SECONDS ? $b : ['start' => $now, 'count' => 0];
        $this->session->setData(self::BUDGET_KEY, ['start' => (int)$b['start'], 'count' => (int)$b['count'] + 1]);
    }

    /** @param array{status:string, provider:string, keyId:string, identity:string} $result Salida de {@see BrowserAgentSignature::resolve()}. */
    public function record(array $result): void
    {
        $status = (string)($result['status'] ?? '');
        if ($status === 'spoofed') {
            $this->session->unsetData(self::KEY);
            return;
        }
        $identity = (string)($result['identity'] ?? '');
        if ($status !== 'verified' || $identity === '') {
            return;
        }
        $this->session->setData(self::KEY, [
            'identity' => $identity,
            'provider' => (string)($result['provider'] ?? ''),
            'keyId'    => (string)($result['keyId'] ?? ''),
            'quoteId'  => $this->currentQuoteId(),
            'at'       => $this->now(),
        ]);
    }

    /**
     * @param string|null $quoteId Quote que se va a convertir en pedido.
     * @return array{status:string, provider:string, keyId:string, identity:string, source:string, verifiedAt:string}|null
     */
    public function recall(?string $quoteId): ?array
    {
        $e = $this->session->getData(self::KEY);
        if (!is_array($e)) {
            return null;
        }
        $at = (int)($e['at'] ?? 0);
        if ($this->now() - $at >= self::SESSION_TTL_SECONDS || $this->now() < $at) {
            $this->session->unsetData(self::KEY);
            return null;
        }
        $stored = isset($e['quoteId']) && $e['quoteId'] !== '' ? (string)$e['quoteId'] : null;
        if ($stored === null || $quoteId === null || $quoteId === '' || $stored !== $quoteId) {
            return null;
        }
        $this->logger->info('[trusteed] browser_agent_signature reused source=' . self::SOURCE_EARLIER);
        return [
            'status'     => 'verified',
            'provider'   => (string)($e['provider'] ?? ''),
            'keyId'      => (string)($e['keyId'] ?? ''),
            'identity'   => (string)$e['identity'],
            'source'     => self::SOURCE_EARLIER,
            'verifiedAt' => gmdate('Y-m-d\TH:i:s\Z', $at),
        ];
    }

    private function currentQuoteId(): ?string
    {
        $id = method_exists($this->session, 'getQuoteId') ? $this->session->getQuoteId() : null;
        return $id === null || $id === '' || $id === 0 || $id === '0' ? null : (string)$id;
    }

    private function now(): int
    {
        return ($this->clock)();
    }
}
