<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Model\Discovery;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\Lock\LockManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Relays, byte for byte, the agent card the central API generates for this store, with the same server-side
 * cache mechanism as {@see UcpProfileRelay}: the Magento cache, keyed by the API base and the store id only
 * (nothing that comes from the request, so a query string cannot get around it).
 *
 * A valid card is kept 300 seconds with its signature headers; a failure is kept 60 seconds, so an anonymous
 * flood of requests costs the central API about one call per minute per store (two around a change of minute,
 * because the lock name changes then). When the cache is empty,
 * concurrent requests wait on one Magento lock for the first one to fill it (UcpProfileRelay has no such guard).
 * One warning is logged per failure that gets cached, not per request.
 *
 * The lock name carries a 60-second time bucket. Magento's cache lock provider (`lock/provider=cache`) keeps a lock
 * until it expires (up to 7200 seconds) if the process holding it dies abruptly; with the bucket, such a lock can
 * only block this store for the minute it belongs to, because the next minute uses a different name. A request that
 * cannot get the lock and finds no cached card gets `transient = true`: the caller must answer without caching it.
 *
 * The caller has already checked the host with ApiBaseUrlValidator and passes the result in `$hostAuthorized`.
 */
class AgentCardRelay
{
    public const TTL_OK = 300;
    public const TTL_ERROR = 60;
    public const MAX_BYTES = 262144;
    public const SIGNATURE_HEADERS = ['X-JWS-Signature', 'X-JWS-Kid', 'X-JWS-Signed-At', 'X-Manifest-Hash'];
    private const CACHE_KEY_PREFIX = 'trusteed_agent_card_';
    private const LOCK_WAIT_SECONDS = 2;

    public function __construct(
        private readonly CacheInterface $cache,
        private readonly LockManagerInterface $locks,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @return array{ok:bool, body:string, headers:array<string,string>, transient:bool}
     */
    public function fetch(string $apiBase, string $merchantId, bool $hostAuthorized, ?int $now = null): array
    {
        $now = $now ?? time();
        $key = self::CACHE_KEY_PREFIX . sha1($apiBase . "\n" . $merchantId);

        $hit = $this->fresh($key, $now);
        if ($hit !== null) {
            return $hit;
        }

        // short name: some lock providers cap the length
        $lockName = 'trusteed_ac_' . substr(sha1($key), 0, 24) . '_' . intdiv($now, self::TTL_ERROR);
        if (!$this->locks->lock($lockName, self::LOCK_WAIT_SECONDS)) {
            // Another request is filling the cache: use what it left, never call the API from here.
            return $this->fresh($key, $now) ?? $this->failure(true);
        }
        try {
            $hit = $this->fresh($key, $now);
            if ($hit !== null) {
                return $hit;
            }
            $entry = $this->request($apiBase, $merchantId, $hostAuthorized);
            if (!$entry['ok']) {
                // Around a change of minute another request may have stored a valid card meanwhile: keep it.
                $current = $this->fresh($key, $now);
                if ($current !== null && $current['ok']) {
                    return $current;
                }
            }
            $this->cache->save(
                (string)json_encode($entry + ['at' => $now]),
                $key,
                ['trusteed_agent_card'],
                $entry['ok'] ? self::TTL_OK : self::TTL_ERROR
            );
            if (!$entry['ok']) {
                $this->logger->warning('[trusteed] agent-card unavailable: ' . $entry['reason']);
            }
            return ['ok' => $entry['ok'], 'body' => $entry['body'], 'headers' => $entry['headers'], 'transient' => false];
        } finally {
            $this->locks->unlock($lockName);
        }
    }

    /** @return array{ok:bool, body:string, headers:array<string,string>, transient:bool}|null */
    private function fresh(string $key, int $now): ?array
    {
        $raw = $this->cache->load($key);
        $e = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($e) || !isset($e['ok'], $e['at'], $e['body'], $e['headers']) || !is_string($e['body'])) {
            return null;
        }
        $ttl = $e['ok'] ? self::TTL_OK : self::TTL_ERROR;
        if ($now - (int)$e['at'] >= $ttl) {
            return null;
        }
        return ['ok' => (bool)$e['ok'], 'body' => $e['body'], 'headers' => (array)$e['headers'], 'transient' => false];
    }

    /** @return array{ok:bool, body:string, headers:array<string,string>, transient:bool} */
    private function failure(bool $transient): array
    {
        return ['ok' => false, 'body' => '', 'headers' => [], 'transient' => $transient];
    }

    /** @return array{ok:bool, body:string, headers:array<string,string>, reason:string} */
    private function request(string $apiBase, string $merchantId, bool $hostAuthorized): array
    {
        $fail = static fn (string $reason): array => ['ok' => false, 'body' => '', 'headers' => [], 'reason' => $reason];
        if (!$hostAuthorized) {
            return $fail('host_rejected');
        }
        $res = $this->httpGet($apiBase . '/.well-known/agent-card.json?store=' . rawurlencode($merchantId));
        $body = (string)($res['body'] ?? '');
        if ((int)($res['code'] ?? 0) !== 200) {
            return $fail('upstream_status');
        }
        if ($body === '' || strlen($body) > self::MAX_BYTES) {
            return $fail('body_size');
        }
        if (!is_object(json_decode($body))) {
            return $fail('body_not_json_object');
        }
        $headers = [];
        foreach (self::SIGNATURE_HEADERS as $name) {
            $value = $res['headers'][$name] ?? null;
            if (is_string($value) && $value !== '') {
                $headers[$name] = str_replace(["\r", "\n"], '', $value);
            }
        }
        return ['ok' => true, 'body' => $body, 'headers' => $headers, 'reason' => ''];
    }

    public static function isHttps(string $url): bool
    {
        return str_starts_with($url, 'https://');
    }

    /**
     * Extra cURL options; tests add a CA bundle and shorter timeouts here, nothing else.
     *
     * @return array<int,mixed>
     */
    protected function extraCurlOptions(): array
    {
        return [];
    }

    /**
     * https only, no redirects, short timeouts, capped size; an incomplete response (curl_exec false) is a
     * failure. Protected so tests can replace the transport.
     *
     * @return array{code:int, body:string, headers:array<string,string>}
     */
    protected function httpGet(string $url): array
    {
        $fail = ['code' => 0, 'body' => '', 'headers' => []];
        if (!self::isHttps($url) || !function_exists('curl_init') || ($ch = curl_init($url)) === false) {
            return $fail;
        }
        $body = '';
        $headers = [];
        curl_setopt_array($ch, array_replace([
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_WRITEFUNCTION => static function ($c, string $chunk) use (&$body): int {
                $body .= $chunk;
                return strlen($body) > self::MAX_BYTES + 1 ? -1 : strlen($chunk);
            },
            CURLOPT_HEADERFUNCTION => static function ($c, string $line) use (&$headers): int {
                $parts = explode(':', $line, 2);
                if (count($parts) === 2) {
                    $headers[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return strlen($line);
            },
        ], $this->extraCurlOptions()));
        $ok = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($ok === false || strlen($body) > self::MAX_BYTES) {
            return $fail;
        }

        $out = [];
        foreach (self::SIGNATURE_HEADERS as $name) {
            if (isset($headers[strtolower($name)])) {
                $out[$name] = $headers[strtolower($name)];
            }
        }
        return ['code' => $code, 'body' => $body, 'headers' => $out];
    }
}
