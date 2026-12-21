<?php

declare(strict_types=1);

namespace Ghala;

/** What came with an answer besides its body. */
final class Meta
{
    public function __construct(
        public readonly int $status,
        public readonly ?string $requestId,
        /** The key the call was sent with, when it was a send. */
        public readonly ?string $idempotencyKey,
        /** True when Ghala answered from an earlier call with the same key, and sent nothing new. */
        public readonly bool $replayed,
        public readonly ?RateLimit $rateLimit,
    ) {
    }
}
