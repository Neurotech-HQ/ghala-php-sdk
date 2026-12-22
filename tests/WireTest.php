<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\GhalaException;

/** What actually goes on the wire, after the SDK has shaped the call. */
final class WireTest extends GhalaTestCase
{
    public function testAFilteredRecipientListIsSentAsAJsonList(): void
    {
        $this->http->reply(201, ['job_id' => 'j1']);
        $numbers = ['255700000001', '', '255700000003'];

        $this->client()->messages()->send([
            'channel' => 'sms', 'from' => 'ACME', 'text' => 'Hi',
            'to' => array_unique(array_filter($numbers)), // keys 0 and 2 survive
        ]);

        $this->assertStringContainsString('"to":["255700000001","255700000003"]', (string) $this->http->requests[0]['body']);
    }

    public function testACollectionOfRecipientsIsSentAsAList(): void
    {
        $this->http->reply(201, ['job_id' => 'j1']);
        $collection = new class (['255700000001', '255700000002']) {
            /** @param list<string> $items */
            public function __construct(private array $items)
            {
            }

            /** @return list<string> */
            public function toArray(): array
            {
                return $this->items;
            }
        };

        $this->client()->messages()->send(['channel' => 'sms', 'from' => 'ACME', 'text' => 'Hi', 'to' => $collection]);

        $this->assertStringContainsString('"to":["255700000001","255700000002"]', (string) $this->http->requests[0]['body']);
    }

    public function testAGeneratorOfRecipientsIsSentAsAList(): void
    {
        $this->http->reply(201, ['job_id' => 'j1']);
        $numbers = (static function (): \Generator {
            yield 'a' => '255700000001';
            yield 'b' => '255700000002';
        })();

        $this->client()->messages()->send(['channel' => 'sms', 'from' => 'ACME', 'text' => 'Hi', 'to' => $numbers]);

        $this->assertStringContainsString('"to":["255700000001","255700000002"]', (string) $this->http->requests[0]['body']);
    }

    public function testEmptyAttributesAreAnObjectNotAList(): void
    {
        $this->http->reply(201, ['id' => 'c1'])->reply(200, ['id' => 'c1']);

        $this->client()->contacts()->create(['phone' => '255712345678', 'attributes' => []]);
        $this->client()->contacts()->update('c1', ['phone' => '255712345678', 'attributes' => []]);

        $this->assertStringContainsString('"attributes":{}', (string) $this->http->requests[0]['body']);
        $this->assertStringContainsString('"attributes":{}', (string) $this->http->requests[1]['body']);
    }

    public function testARedirectIsAnErrorAndIsNotRetried(): void
    {
        $this->http->reply(301, [], ['Location' => 'https://elsewhere.test/v1/messages']);

        try {
            $this->client()->messages()->send(['channel' => 'sms', 'from' => 'ACME', 'to' => '255712345678', 'text' => 'Hi']);
            $this->fail('expected unexpected_redirect');
        } catch (GhalaException $e) {
            $this->assertSame('unexpected_redirect', $e->errorCode());
            $this->assertSame(301, $e->status());
            $this->assertFalse($e->retryable());
        }
        $this->assertCount(1, $this->http->requests);
    }

    public function testABaseUrlThatWouldSendTheKeyInClearTextIsRefused(): void
    {
        $refused = 0;
        foreach (['http://api.ghala.io', 'ftp://x.test', 'not a url'] as $url) {
            try {
                new \Ghala\Ghala('ghala_test_a_b', ['base_url' => $url]);
            } catch (\InvalidArgumentException) {
                ++$refused;
            }
        }
        $this->assertSame(3, $refused);
    }

    public function testHttpsAndLoopbackHttpAreAllowed(): void
    {
        foreach (['https://api.ghala.io', 'http://localhost:8080', 'http://127.0.0.1:9', 'http://[::1]:9'] as $url) {
            $this->assertSame(rtrim($url, '/'), (new \Ghala\Ghala('ghala_test_a_b', ['base_url' => $url]))->baseUrl());
        }
    }
}
