<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Meta;
use Ghala\Model;

final class OtpSent extends Model
{
    /**
     * @param list<array<string, mixed>> $channels One row per channel tried, with its status.
     * @param array<string, mixed>       $raw
     */
    public function __construct(
        public readonly string $otpId,
        public readonly string $expiresAt,
        public readonly array $channels,
        array $raw = [],
        ?Meta $meta = null,
    ) {
        parent::__construct($raw, $meta);
    }

    public static function fromArray(array $raw, ?Meta $meta = null): static
    {
        $channels = [];
        foreach (self::arr($raw, 'channels') as $row) {
            if (is_array($row)) {
                $channels[] = $row;
            }
        }

        return new static(
            otpId: (string) ($raw['otp_id'] ?? ''),
            expiresAt: (string) ($raw['expires_at'] ?? ''),
            channels: $channels,
            raw: $raw,
            meta: $meta,
        );
    }
}
