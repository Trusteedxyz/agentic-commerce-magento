<?php

declare(strict_types=1);

namespace Trusteed\AgenticCommerce\Test\Unit\Support {

/**
 * Switch for the namespaced cURL shims declared below. Inactive by default: the shims call the real functions.
 * Active: nothing goes to the network; `$script` plays the part of curl_exec.
 */
final class CurlSpy
{
    public static bool $active = false;
    /** @var list<string> */
    public static array $initUrls = [];
    /** @var array<int,mixed> */
    public static array $options = [];
    /** @var (callable(array<int,mixed>):bool)|null */
    public static $script = null;
    public static int $httpCode = 200;

    public static function reset(): void
    {
        self::$active = false;
        self::$initUrls = [];
        self::$options = [];
        self::$script = null;
        self::$httpCode = 200;
    }
}
}

namespace Trusteed\AgenticCommerce\Model\Discovery {

use Trusteed\AgenticCommerce\Test\Unit\Support\CurlSpy;

if (!function_exists(__NAMESPACE__ . '\\curl_init')) {
    function curl_init(?string $url = null)
    {
        CurlSpy::$initUrls[] = (string)$url;
        return \curl_init($url);
    }

    function curl_setopt_array($handle, array $options): bool
    {
        if (CurlSpy::$active) {
            CurlSpy::$options = $options;
        }
        return \curl_setopt_array($handle, $options);
    }

    function curl_exec($handle)
    {
        if (CurlSpy::$active && CurlSpy::$script !== null) {
            return (CurlSpy::$script)(CurlSpy::$options);
        }
        return \curl_exec($handle);
    }

    function curl_getinfo($handle, ?int $option = null)
    {
        if (CurlSpy::$active && $option === CURLINFO_HTTP_CODE) {
            return CurlSpy::$httpCode;
        }
        return $option === null ? \curl_getinfo($handle) : \curl_getinfo($handle, $option);
    }
}
}
