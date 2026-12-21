<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Model;

final class OtpVerified extends Model
{
    public readonly string $otpId;
    public readonly bool $verified;
    public readonly string $purpose;
    public readonly string $identifier;
    public readonly string $channel;
    public readonly string $verifiedAt;

    protected function hydrate(array $raw): void
    {
        $this->otpId = (string) ($raw['otp_id'] ?? '');
        $this->verified = (bool) ($raw['verified'] ?? false);
        $this->purpose = (string) ($raw['purpose'] ?? '');
        $this->identifier = (string) ($raw['identifier'] ?? '');
        $this->channel = (string) ($raw['channel'] ?? '');
        $this->verifiedAt = (string) ($raw['verified_at'] ?? '');
    }
}
