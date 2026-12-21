<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\GhalaException;

final class RetryTest extends GhalaTestCase
{
    /** @return array<string, mixed> */
    private function sms(): array
    {
        return ['channel' => 'sms', 'from' => 'ACME', 'to' => '255712345678', 'text' => 'Hi'];
    }

    public function testARetryableSendIsRepeatedWithTheSameKey(): void
    {
        $this->http
            ->reply(429, $this->error('rate_limited', true, 'rate_limit'), ['Retry-After' => '3'])
            ->reply(201, ['job_id' => 'j1', 'status' => 'sent']);

        $result = $this->client()->messages()->send($this->sms());

        $this->assertSame('j1', $result['job_id']);
        $this->assertCount(2, $this->http->requests);
        $first = $this->http->requests[0]['headers']['Idempotency-Key'];
        $this->assertNotSame('', $first);
        $this->assertSame($first, $this->http->requests[1]['headers']['Idempotency-Key']);
        $this->assertSame([3.0], $this->slept);
    }

    public function testAKeyYouGiveIsUsedAsIs(): void
    {
        $this->http->reply(201, ['job_id' => 'j1']);
        $this->client()->messages()->send($this->sms(), 'order-1042-ready');

        $this->assertSame('order-1042-ready', $this->http->requests[0]['headers']['Idempotency-Key']);
    }

    public function testANonRetryableErrorIsNotRepeated(): void
    {
        $this->http->reply(402, $this->error('insufficient_funds', false));
        $this->expectException(GhalaException::class);
        try {
            $this->client()->messages()->send($this->sms());
        } finally {
            $this->assertCount(1, $this->http->requests);
        }
    }

    public function testProviderUnavailableIsNeverRepeatedOnASend(): void
    {
        $this->http->reply(503, $this->error('provider_unavailable', true, 'unavailable'));
        try {
            $this->client()->messages()->send($this->sms());
            $this->fail('expected an exception');
        } catch (GhalaException $e) {
            $this->assertSame('provider_unavailable', $e->errorCode());
            $this->assertCount(1, $this->http->requests);
        }
    }

    public function testANetworkFailureOnASendIsRepeatedWithTheSameKey(): void
    {
        $this->http
            ->fail(new GhalaException('timed out', 'timeout', 0, true))
            ->reply(201, ['job_id' => 'j2']);

        $this->client()->messages()->send($this->sms());

        $this->assertCount(2, $this->http->requests);
        $this->assertSame(
            $this->http->requests[0]['headers']['Idempotency-Key'],
            $this->http->requests[1]['headers']['Idempotency-Key'],
        );
    }

    public function testAWriteWithoutAKeyIsNeverRepeated(): void
    {
        $this->http->reply(429, $this->error('rate_limited', true, 'rate_limit'));
        try {
            $this->client()->contacts()->create(['phone' => '255712345678']);
            $this->fail('expected an exception');
        } catch (GhalaException) {
            $this->assertCount(1, $this->http->requests);
        }
    }

    public function testAReadIsRepeated(): void
    {
        $this->http
            ->reply(500, $this->error('internal', true, 'internal'))
            ->reply(200, ['wallet' => ['balance_minor' => 5]]);

        $this->assertSame(5, $this->client()->wallet()->balance()['wallet']['balance_minor']);
        $this->assertCount(2, $this->http->requests);
    }

    public function testItGivesUpAfterTheLimit(): void
    {
        $limit = $this->error('rate_limited', true, 'rate_limit');
        $this->http->reply(429, $limit)->reply(429, $limit)->reply(429, $limit);

        try {
            $this->client(2)->messages()->send($this->sms());
            $this->fail('expected an exception');
        } catch (GhalaException $e) {
            $this->assertSame('rate_limited', $e->errorCode());
            $this->assertCount(3, $this->http->requests);
        }
    }

    public function testNoRetriesWhenSetToZero(): void
    {
        $this->http->reply(429, $this->error('rate_limited', true, 'rate_limit'));
        try {
            $this->client(0)->messages()->send($this->sms());
            $this->fail('expected an exception');
        } catch (GhalaException) {
            $this->assertCount(1, $this->http->requests);
        }
    }

    public function testBadKeysAreRefusedBeforeAnythingIsSent(): void
    {
        foreach (['', str_repeat('a', 256), 'has space', "tab\there"] as $bad) {
            try {
                $this->client()->messages()->send($this->sms(), $bad);
                $this->fail('expected an exception for ' . json_encode($bad));
            } catch (\InvalidArgumentException) {
                $this->assertCount(0, $this->http->requests);
            }
        }
    }
}
