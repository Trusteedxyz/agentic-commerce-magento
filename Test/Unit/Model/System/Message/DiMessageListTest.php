<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Model\System\Message;

use PHPUnit\Framework\TestCase;

/**
 * `etc/di.xml` enganchaba el aviso a `Magento\AdminNotification\Model\System\MessageList` (no existe en
 * Magento 2.4.7) con `xsi:type="object"`: el aviso EnforcementNotProvisioned nunca se mostraba. La clase real es
 * `Magento\Framework\Notification\MessageList`, cuyo argumento `messages` es una lista de NOMBRES de clase
 * (`objectManager->get($messageClass)`), es decir `xsi:type="string"`.
 */
final class DiMessageListTest extends TestCase
{
    private const MESSAGE_LIST = 'Magento\\Framework\\Notification\\MessageList';

    /** FQCN de `<type name>` / `<preference for>` verificados contra vendor/magento de Magento 2.4.7. */
    private const VERIFIED_MAGENTO_DI_TYPES = [
        'Magento\\Framework\\Console\\CommandListInterface',
        'Magento\\Framework\\Notification\\MessageList',
        'Magento\\Framework\\App\\RouterList',
        'Magento\\Sales\\Api\\OrderRepositoryInterface',
        'Magento\\Sales\\Model\\Order\\Payment',
    ];

    private function diFiles(): array
    {
        $root = dirname(__DIR__, 5);
        return array_merge([$root . '/etc/di.xml'], glob($root . '/etc/*/di.xml') ?: []);
    }

    public function testEveryMagentoTypeInDiXmlIsAVerifiedRealClass(): void
    {
        $unknown = [];
        foreach ($this->diFiles() as $file) {
            $xml = simplexml_load_string((string) file_get_contents($file));
            foreach ($xml->xpath('//type | //preference') as $node) {
                $name = (string) ($node['name'] ?? $node['for']);
                if (str_starts_with($name, 'Magento\\') && !in_array($name, self::VERIFIED_MAGENTO_DI_TYPES, true)) {
                    $unknown[] = basename(dirname($file)) . '/di.xml: ' . $name;
                }
            }
        }
        self::assertSame([], $unknown, 'Clase de Magento no verificada contra vendor');
    }

    /**
     * Va en `etc/adminhtml/di.xml`, no en el global: los módulos core registran `messages` en el área adminhtml y
     * `ObjectManager\Config\Config` mezcla área y global con `array_replace` de un solo nivel, de modo que el
     * argumento `messages` del área sustituye al global entero y el item de Trusteed se perdería.
     */
    public function testEnforcementMessageIsRegisteredAsAStringOnTheAdminhtmlMessageList(): void
    {
        $xml = simplexml_load_string((string) file_get_contents(dirname(__DIR__, 5) . '/etc/adminhtml/di.xml'));
        $items = $xml->xpath('//type[@name="' . self::MESSAGE_LIST . '"]/arguments/argument[@name="messages"]/item');
        self::assertCount(1, $items);
        self::assertSame('trusteed_enforcement_not_provisioned', (string) $items[0]['name']);
        self::assertSame('string', (string) $items[0]->attributes('http://www.w3.org/2001/XMLSchema-instance')['type']);
        self::assertSame(
            'Trusteed\\AgenticCommerce\\Model\\System\\Message\\EnforcementNotProvisioned',
            trim((string) $items[0])
        );
    }

    public function testGlobalDiXmlDoesNotRegisterTheMessageList(): void
    {
        $xml = simplexml_load_string((string) file_get_contents(dirname(__DIR__, 5) . '/etc/di.xml'));
        self::assertSame([], $xml->xpath('//type[@name="' . self::MESSAGE_LIST . '"]'), 'El área adminhtml lo pisaría');
    }
}
