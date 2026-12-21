<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\GhalaException;

final class ErrorTest extends GhalaTestCase
{
    public function testTheEnvelopeBecomesTheException(): void
    {
        $this->http->reply(402, $this->error('insufficient_funds', false), ['X-Request-Id' => 'hdr_1', 'Retry-After' => '12']);

        try {
            $this->client()->messages()->send(['channel' => 'sms', 'from' => 'ACME', 'to' => '255712345678', 'text' => 'Hi'], 'k-1');
            $this->fail('expected an exception');
        } catch (GhalaException $e) {
            $this->assertSame('insufficient_funds', $e->errorCode());
            $this->assertSame(402, $e->status());
            $this->assertFalse($e->retryable());
            $this->assertSame('req_123', $e->requestId());
            $this->assertSame(12, $e->retryAfter());
            $this->assertSame('k-1', $e->idempotencyKey());
            $this->assertSame('reason text', $e->getMessage());
        }
    }

    public function testFieldIsKept(): void
    {
        $this->http->reply(400, $this->error('unknown_field', false, 'invalid', 'too'));
        try {
            $this->client()->contacts()->create(['phone' => '1']);
            $this->fail('expected an exception');
        } catch (GhalaException $e) {
            $this->assertSame('too', $e->field());
        }
    }

    public function testAnErrorWithoutAnEnvelopeStillHasACode(): void
    {
        $this->http->reply(500, ['message' => 'boom']);
        try {
            $this->client(0)->wallet()->balance();
            $this->fail('expected an exception');
        } catch (GhalaException $e) {
            $this->assertSame('unknown', $e->errorCode());
            $this->assertSame(500, $e->status());
            $this->assertFalse($e->retryable());
        }
    }
}
