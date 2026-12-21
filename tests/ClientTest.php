<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\Ghala;

final class ClientTest extends GhalaTestCase
{
    protected function tearDown(): void
    {
        putenv('GHALA_KEY');
        putenv('GHALA_API_URL');
        parent::tearDown();
    }

    public function testNoKeyIsRefused(): void
    {
        putenv('GHALA_KEY');
        $this->expectException(\InvalidArgumentException::class);
        new Ghala();
    }

    public function testKeyComesFromTheEnvironment(): void
    {
        putenv('GHALA_KEY=ghala_test_envkey_secret');
        $client = Ghala::fromEnv(['transport' => $this->http]);
        $this->http->reply(200, ['wallet' => ['balance_minor' => 1]]);
        $client->wallet()->balance();

        $this->assertSame('Bearer ghala_test_envkey_secret', $this->http->requests[0]['headers']['Authorization']);
        $this->assertTrue($client->isTestKey());
    }

    public function testDefaultBaseUrlAndOverrides(): void
    {
        $client = new Ghala('ghala_live_a_b', ['transport' => $this->http]);
        $this->assertSame('https://api.ghala.io', $client->baseUrl());
        $this->assertFalse($client->isTestKey());

        putenv('GHALA_API_URL=https://example.test/');
        $this->assertSame('https://example.test', (new Ghala('ghala_live_a_b'))->baseUrl());
        $this->assertSame('https://other.test', (new Ghala('ghala_live_a_b', ['base_url' => 'https://other.test']))->baseUrl());
    }

    public function testTheKeyDoesNotShowInADump(): void
    {
        $client = $this->client();
        ob_start();
        var_dump($client);
        $dump = (string) ob_get_clean();

        $this->assertStringNotContainsString('secretsecretsecret', $dump);
        $this->assertStringContainsString('ghala_test_abc1...', $dump);
    }

    public function testEveryRequestCarriesTheStandardHeaders(): void
    {
        $this->http->reply(200, ['wallet' => []]);
        $this->client()->wallet()->balance();

        $request = $this->http->requests[0];
        $this->assertSame('GET', $request['method']);
        $this->assertSame('https://api.ghala.io/v1/wallet', $request['url']);
        $this->assertSame('application/json', $request['headers']['Accept']);
        $this->assertSame('ghala-php/' . Ghala::VERSION, $request['headers']['User-Agent']);
        $this->assertArrayNotHasKey('Idempotency-Key', $request['headers']);
    }

    public function testQueryValuesAreEncodedAndNullsDropped(): void
    {
        $this->http->reply(200, ['data' => [], 'has_more' => false]);
        $this->client()->messages()->list(['phone' => '+255 712', 'test' => true, 'status' => null, 'limit' => 5]);

        $this->assertSame(
            'https://api.ghala.io/v1/messages?phone=%2B255%20712&test=true&limit=5',
            $this->http->requests[0]['url'],
        );
    }

    public function testAnAnswerThatIsNotJsonIsAnError(): void
    {
        $this->http->replyRaw(200, '<html>bad gateway</html>');
        try {
            $this->client(0)->wallet()->balance();
            $this->fail('expected an exception');
        } catch (\Ghala\GhalaException $e) {
            $this->assertSame('unknown', $e->errorCode());
        }
    }
}
