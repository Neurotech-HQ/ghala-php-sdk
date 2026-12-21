<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Model;

final class OtpSent extends Model
{
    public readonly string $otpId;
    public readonly string $expiresAt;
    /** @var list<array<string, mixed>> One row per channel tried, with its status. */
    public readonly array $channels;

    protected function hydrate(array $raw): void
    {
        $this->otpId = (string) ($raw['otp_id'] ?? '');
        $this->expiresAt = (string) ($raw['expires_at'] ?? '');
        $this->channels = array_values(self::arr($raw, 'channels'));
    }
}
