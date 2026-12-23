<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Model\Discovery;

require_once __DIR__ . '/../../../../Model/Discovery/AgentCardRelay.php';
require_once __DIR__ . '/../../Support/RelayDoubles.php';
require_once __DIR__ . '/../../Support/CurlSpy.php';

use PHPUnit\Framework\TestCase;
use Trusteed\AgenticCommerce\Model\Discovery\AgentCardRelay;
use Trusteed\AgenticCommerce\Test\Unit\Support\CurlSpy;
use Trusteed\AgenticCommerce\Test\Unit\Support\RelayDoubles;

/**
 * The real cURL transport of AgentCardRelay against a local TLS server started by the test (self-signed
 * certificate, trusted only when a test adds it as CA).
 */
final class AgentCardRelayTransportTest extends TestCase
{
    private static string $dir = '';
    private static string $pem = '';
    private static string $log = '';
    private static int $port = 0;
    /** @var resource|null */
    private static $proc = null;

    public static function setUpBeforeClass(): void
    {
        if (!extension_loaded('openssl') || !function_exists('curl_init') || !function_exists('proc_open')) {
            self::markTestSkipped('openssl, curl and proc_open are needed for the transport tests');
        }
        self::$dir = sys_get_temp_dir() . '/acr-' . bin2hex(random_bytes(6));
        mkdir(self::$dir);
        $cnf = self::$dir . '/o.cnf';
        file_put_contents($cnf, "[req]\ndistinguished_name=dn\nprompt=no\nx509_extensions=v3\n[dn]\nCN=localhost\n"
            . "[v3]\nsubjectAltName=DNS:localhost,IP:127.0.0.1\nbasicConstraints=CA:TRUE\n");
        $opts = ['config' => $cnf, 'x509_extensions' => 'v3', 'digest_alg' => 'sha256'];
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'config' => $cnf]);
        $csr = openssl_csr_new(['commonName' => 'localhost'], $key, $opts);
        $cert = openssl_csr_sign($csr, null, $key, 2, $opts);
        openssl_x509_export($cert, $certPem);
        openssl_pkey_export($key, $keyPem, null, ['config' => $cnf]);
        self::$pem = self::$dir . '/cert.pem';
        file_put_contents(self::$pem, $certPem . $keyPem);
        self::$log = self::$dir . '/requests.log';
        touch(self::$log);

        self::$proc = proc_open(
            [PHP_BINARY, __DIR__ . '/../../Support/tls-fixture-server.php', self::$pem, self::$log],
            [1 => ['pipe', 'w'], 2 => ['file', self::$dir . '/server.err', 'w']],
            $pipes
        );
        self::$port = (int)fgets($pipes[1]);
        self::assertGreaterThan(0, self::$port, 'the local TLS server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$proc)) {
            proc_terminate(self::$proc);
            proc_close(self::$proc);
        }
        foreach (glob(self::$dir . '/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir(self::$dir);
    }

    /** @return list<string> */
    private function served(): array
    {
        return array_values(array_filter(explode("\n", (string)file_get_contents(self::$log))));
    }

    private function relay(bool $trustCertificate, int $timeout = 5): object
    {
        $ca = $trustCertificate ? self::$pem : null;
        return new class (RelayDoubles::cache(), RelayDoubles::lock(), RelayDoubles::logger(), $ca, $timeout, self::$port) extends AgentCardRelay {
            public function __construct($c, $l, $log, private ?string $ca, private int $timeout, private int $port)
            {
                parent::__construct($c, $l, $log);
            }

            protected function extraCurlOptions(): array
            {
                return ($this->ca !== null ? [CURLOPT_CAINFO => $this->ca] : [])
                    + [CURLOPT_TIMEOUT => $this->timeout, CURLOPT_RESOLVE => ['wrong-name.test:' . $this->port . ':127.0.0.1']];
            }

            /** @return array{code:int, body:string, headers:array<string,string>} */
            public function get(string $url): array
            {
                return $this->httpGet($url);
            }
        };
    }

    private function url(string $scenario): string
    {
        return 'https://localhost:' . self::$port . '/.well-known/agent-card.json?store=' . $scenario;
    }

    public function testOkReturnsBodyAndSignatureHeadersOnly(): void
    {
        $r = $this->relay(true)->get($this->url('ok'));
        self::assertSame(200, $r['code']);
        self::assertSame('{"name":"card","n":1}', $r['body']);
        self::assertSame(['X-JWS-Signature' => 'sig-1', 'X-JWS-Kid' => 'kid-1'], $r['headers']);
    }

    public function testCertificateIsVerified(): void
    {
        $r = $this->relay(false)->get($this->url('ok'));
        self::assertSame(0, $r['code']);
        self::assertSame('', $r['body']);
    }

    public function testCertificateMustMatchTheHostName(): void
    {
        $url = 'https://wrong-name.test:' . self::$port . '/.well-known/agent-card.json?store=ok';
        $r = $this->relay(true)->get($url);
        self::assertSame(0, $r['code']);
        self::assertSame('', $r['body']);
    }

    public function testRedirectIsNotFollowed(): void
    {
        $before = count($this->served());
        $r = $this->relay(true)->get($this->url('redirect'));
        self::assertSame(302, $r['code']);
        self::assertSame(['redirect'], array_slice($this->served(), $before), 'the Location target must not be requested');
    }

    public function testOversizedBodyIsRejected(): void
    {
        $r = $this->relay(true)->get($this->url('big'));
        self::assertSame(0, $r['code']);
        self::assertSame('', $r['body']);
    }

    public function testTruncatedResponseIsRejected(): void
    {
        $r = $this->relay(true)->get($this->url('cut'));
        self::assertSame(0, $r['code']);
        self::assertSame('', $r['body']);
    }

    public function testSlowServerHitsTheTimeout(): void
    {
        $t = microtime(true);
        $r = $this->relay(true, 1)->get($this->url('slow'));
        self::assertSame(0, $r['code']);
        self::assertLessThan(2.9, microtime(true) - $t);
    }

    public function testPlainHttpIsNeverRequested(): void
    {
        $before = count($this->served());
        $r = $this->relay(true)->get('http://localhost:' . self::$port . '/.well-known/agent-card.json?store=ok');
        self::assertSame(0, $r['code']);
        self::assertCount($before, $this->served());
    }

    protected function tearDown(): void
    {
        CurlSpy::reset();
    }

    /** The production relay, with no test options added: what the options assertions must see. */
    private function plainRelay(): object
    {
        return new class (RelayDoubles::cache(), RelayDoubles::lock(), RelayDoubles::logger()) extends AgentCardRelay {
            /** @return array{code:int, body:string, headers:array<string,string>} */
            public function get(string $url): array
            {
                return $this->httpGet($url);
            }
        };
    }

    /** @return array<int,mixed> the options the relay gave to cURL for an https URL */
    private function optionsForHttps(): array
    {
        CurlSpy::$active = true;
        CurlSpy::$script = static fn (array $o): bool => true;
        $this->plainRelay()->get('https://api.example-host.test/x');
        return CurlSpy::$options;
    }

    public function testCurlOptionsAreTheDocumentedOnes(): void
    {
        $o = $this->optionsForHttps();
        self::assertSame(3, $o[CURLOPT_CONNECTTIMEOUT]);
        self::assertSame(5, $o[CURLOPT_TIMEOUT]);
        self::assertFalse($o[CURLOPT_FOLLOWLOCATION]);
        self::assertTrue($o[CURLOPT_SSL_VERIFYPEER]);
        self::assertSame(2, $o[CURLOPT_SSL_VERIFYHOST]);
        self::assertSame(CURLPROTO_HTTPS, $o[CURLOPT_PROTOCOLS]);
    }

    public function testPlainHttpNeverReachesCurl(): void
    {
        CurlSpy::$active = true;
        CurlSpy::$script = static fn (array $o): bool => true;
        $r = $this->plainRelay()->get('http://api.example-host.test/x');
        self::assertSame(0, $r['code']);
        self::assertSame([], CurlSpy::$initUrls);
        self::assertTrue(AgentCardRelay::isHttps('https://a'));
        self::assertFalse(AgentCardRelay::isHttps('http://a'));
        self::assertFalse(AgentCardRelay::isHttps('HTTPS://a'));
    }

    public function testDownloadIsCutOnceItExceedsTheLimit(): void
    {
        $write = $this->optionsForHttps()[CURLOPT_WRITEFUNCTION];
        self::assertSame(10, $write(null, str_repeat('a', 10)));
        self::assertSame(-1, $write(null, str_repeat('a', AgentCardRelay::MAX_BYTES + 1)), 'over the cap is cut');
    }

    public function testBodyOverTheLimitIsRejectedEvenIfCurlDidNotStopIt(): void
    {
        CurlSpy::$active = true;
        CurlSpy::$script = static function (array $o): bool {
            $o[CURLOPT_WRITEFUNCTION](null, str_repeat('a', AgentCardRelay::MAX_BYTES + 10));
            return true;
        };
        $r = $this->plainRelay()->get('https://api.example-host.test/x');
        self::assertSame(0, $r['code']);
        self::assertSame('', $r['body']);
    }

    public function testIncompleteResponseIsRejected(): void
    {
        CurlSpy::$active = true;
        CurlSpy::$script = static function (array $o): bool {
            $o[CURLOPT_WRITEFUNCTION](null, '{"name":"');
            return false;
        };
        $r = $this->plainRelay()->get('https://api.example-host.test/x');
        self::assertSame(0, $r['code']);
        self::assertSame('', $r['body']);
    }

    public function testCompleteResponseIsAccepted(): void
    {
        CurlSpy::$active = true;
        CurlSpy::$script = static function (array $o): bool {
            $o[CURLOPT_WRITEFUNCTION](null, '{"a":1}');
            return true;
        };
        $r = $this->plainRelay()->get('https://api.example-host.test/x');
        self::assertSame(200, $r['code']);
        self::assertSame('{"a":1}', $r['body']);
    }
}
