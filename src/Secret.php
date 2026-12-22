<?php

declare(strict_types=1);

namespace Ghala;

/**
 * Keeps the API key out of the client object, so var_dump, var_export, print_r, an (array) cast, serialize and
 * json_encode of the client cannot show it. The key lives here, keyed by the client, and goes when the client does.
 *
 * @internal
 */
final class Secret
{
    /** @var \WeakMap<object, string>|null */
    private static ?\WeakMap $store = null;

    private function __construct()
    {
    }

    public static function set(object $owner, #[\SensitiveParameter] string $value): void
    {
        self::$store ??= new \WeakMap();
        self::$store[$owner] = $value;
    }

    public static function get(object $owner): string
    {
        $store = self::$store;

        return $store !== null && isset($store[$owner]) ? $store[$owner] : '';
    }
}
