<?php

declare(strict_types=1);

namespace Ghala\Resources;

/** One-time codes. Ghala makes the code, sends it and checks it; your system never stores it. */
final class Otp extends Resource
{
    /**
     * Sends a 6-digit code. Needs a key with otp:send.
     *
     * ['identifier' => '255712345678', 'channels' => ['whatsapp', 'sms'], 'purpose' => 'login']
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed> {otp_id, expires_at, channels}
     */
    public function send(array $params, ?string $idempotencyKey = null): array
    {
        return $this->client->request('POST', '/v1/otp', [], $params, true, $idempotencyKey);
    }

    /**
     * Sends the open code again, by otp_id or by identifier and purpose. Too soon is 429 resend_too_soon.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function resend(array $params): array
    {
        return $this->client->request('POST', '/v1/otp/resend', [], $params);
    }

    /**
     * Checks a code. Needs a key with otp:verify, which spends nothing. A wrong, expired or used code
     * throws a GhalaException with errorCode() invalid_code and the tries left in raw()['error'].
     *
     * ['otp_id' => $sent['otp_id'], 'code' => '482913']
     * ['identifier' => '255712345678', 'purpose' => 'login', 'code' => '482913']
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function verify(array $params): array
    {
        return $this->client->request('POST', '/v1/otp/verify', [], $params);
    }
}
