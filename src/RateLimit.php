<?php

declare(strict_types=1);

namespace Ghala;

/** The workspace's request budget for the current window, from the X-RateLimit headers. */
final class RateLimit
{
    public function __construct(
        public readonly int $limit,
        public readonly int $remaining,
        /** Unix seconds when the window resets. */
        public readonly int $resetsAt,
    ) {
    }

    /** @param array<string, string> $headers Lower-cased header names. */
    public static function fromHeaders(array $headers): ?self
    {
        $limit = $headers['x-ratelimit-limit'] ?? null;
        $remaining = $headers['x-ratelimit-remaining'] ?? null;
        $reset = $headers['x-ratelimit-reset'] ?? null;
        if ($limit === null || $remaining === null || $reset === null) {
            return null;
        }
        if (!ctype_digit($limit) || !ctype_digit($remaining) || !ctype_digit($reset)) {
            return null;
        }

        return new self((int) $limit, (int) $remaining, (int) $reset);
    }
}
