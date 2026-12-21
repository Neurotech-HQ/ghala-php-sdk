<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Meta;
use Ghala\Model;

final class OtpVerified extends Model
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $otpId,
        public readonly bool $verified,
        public readonly string $purpose,
        public readonly string $identifier,
        public readonly string $channel,
        public readonly string $verifiedAt,
        array $raw = [],
        ?Meta $meta = null,
    ) {
        parent::__construct($raw, $meta);
    }

    public static function fromArray(array $raw, ?Meta $meta = null): static
    {
        return new static(
            otpId: (string) ($raw['otp_id'] ?? ''),
            verified: (bool) ($raw['verified'] ?? false),
            purpose: (string) ($raw['purpose'] ?? ''),
            identifier: (string) ($raw['identifier'] ?? ''),
            channel: (string) ($raw['channel'] ?? ''),
            verifiedAt: (string) ($raw['verified_at'] ?? ''),
            raw: $raw,
            meta: $meta,
        );
    }
}
