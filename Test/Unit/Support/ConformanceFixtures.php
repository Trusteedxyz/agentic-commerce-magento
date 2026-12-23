<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Support;

use PHPUnit\Framework\Assert;

/**
 * Loads the conformance fixtures kept in Test/fixtures, so the tests run the same way here and in CI.
 * See docs/test-fixtures.md.
 */
final class ConformanceFixtures
{
    public static function path(string $name): string
    {
        $path = dirname(__DIR__, 2) . '/fixtures/' . $name;
        if (!is_file($path)) {
            Assert::fail('conformance fixture "' . $name . '" not found in Test/fixtures');
        }
        return $path;
    }

    /** @return array<string,mixed> */
    public static function load(string $name): array
    {
        $json = json_decode((string) file_get_contents(self::path($name)), true);
        Assert::assertIsArray($json, 'conformance fixture "' . $name . '" is not valid JSON');
        return $json;
    }
}
