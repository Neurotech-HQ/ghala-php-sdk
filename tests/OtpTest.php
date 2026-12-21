<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\GhalaException;

final class OtpTest extends GhalaTestCase
{
    public function testSendCarriesAKey(): void
    {
        $this->http->reply(201, ['otp_id' => 'o1', 'expires_at' => 'x', 'channels' => []]);
        $sent = $this->client()->otp()->send(['identifier' => '255712345678', 'channels' => ['sms'], 'purpose' => 'login']);

        $this->assertSame('o1', $sent['otp_id']);
        $this->assertSame('https://api.ghala.io/v1/otp', $this->http->requests[0]['url']);
        $this->assertArrayHasKey('Idempotency-Key', $this->http->requests[0]['headers']);
    }

    public function testVerifyAndResendUseTheirPathsWithoutAKey(): void
    {
        $this->http->reply(200, ['verified' => true])->reply(200, ['otp_id' => 'o1']);
        $this->client()->otp()->verify(['otp_id' => 'o1', 'code' => '482913']);
        $this->client()->otp()->resend(['otp_id' => 'o1']);

        $this->assertSame('https://api.ghala.io/v1/otp/verify', $this->http->requests[0]['url']);
        $this->assertSame('https://api.ghala.io/v1/otp/resend', $this->http->requests[1]['url']);
        $this->assertArrayNotHasKey('Idempotency-Key', $this->http->requests[0]['headers']);
        $this->assertSame(['otp_id' => 'o1', 'code' => '482913'], $this->http->jsonBody());
    }

    public function testAWrongCodeIsInvalidCode(): void
    {
        $body = $this->error('invalid_code', false);
        $body['error']['attempts_left'] = 4;
        $this->http->reply(422, $body);

        try {
            $this->client()->otp()->verify(['otp_id' => 'o1', 'code' => '000000']);
            $this->fail('expected an exception');
        } catch (GhalaException $e) {
            $this->assertSame('invalid_code', $e->errorCode());
            $this->assertSame(422, $e->status());
            $this->assertSame(4, $e->raw()['error']['attempts_left']);
        }
    }
}
