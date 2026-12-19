<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Controller\Webmcp;

require_once __DIR__ . '/../../stubs/MagentoWebmcpStubs.php';

use PHPUnit\Framework\TestCase;
use Trusteed\AgenticCommerce\Controller\Webmcp\Checkout;

/**
 * Los stubs locales no pueden esconder un `use` que Magento real no resuelve: en la demo
 * `Magento\Framework\App\Action\CsrfAwareActionInterface` (inexistente; la real vive en
 * `Magento\Framework\App\`) dio 500 en POST /trusteed/webmcp/checkout/ y los tests salieron verdes.
 */
final class MagentoNamespacesTest extends TestCase
{
    private const REAL_CSRF = 'Magento\\Framework\\App\\CsrfAwareActionInterface';
    private const WRONG_CSRF = 'Magento\\Framework\\App\\Action\\CsrfAwareActionInterface';

    public function testCheckoutImplementsTheRealMagentoCsrfInterface(): void
    {
        self::assertContains(self::REAL_CSRF, class_implements(Checkout::class) ?: []);
    }

    public function testNoModuleSourceReferencesTheMisplacedCsrfInterface(): void
    {
        $root = dirname(__DIR__, 4);
        $self = realpath(__FILE__);
        $hits = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            $path = $file->getPathname();
            if (!str_ends_with($path, '.php') || str_contains($path, '/vendor/') || realpath($path) === $self) {
                continue;
            }
            if (str_contains((string) file_get_contents($path), 'Action\\CsrfAwareActionInterface')
                || str_contains((string) file_get_contents($path), 'Action\\\\CsrfAwareActionInterface')) {
                $hits[] = substr($path, strlen($root) + 1);
            }
        }
        self::assertSame([], $hits, self::WRONG_CSRF . ' no existe en Magento 2');
    }
}
