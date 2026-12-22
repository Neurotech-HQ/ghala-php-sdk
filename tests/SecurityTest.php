<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\Ghala;
use Ghala\GhalaException;

/** The key is the only secret, and it goes nowhere but the Authorization header. */
final class SecurityTest extends GhalaTestCase
{
    private const KEY = 'ghala_test_sekret_k3y_value';

    private function secretClient(): Ghala
    {
        return new Ghala(self::KEY, ['transport' => $this->http]);
    }

    public function testNoDumpOfTheClientShowsTheKey(): void
    {
        $client = $this->secretClient();

        ob_start();
        var_dump($client);
        print_r($client);
        $out = (string) ob_get_clean();
        $out .= var_export($client, true);
        $out .= json_encode($client) ?: '';
        $out .= print_r((array) $client, true);
        $out .= print_r(get_object_vars($client), true);

        $this->assertStringNotContainsString('sekret_k3y_value', $out);
    }

    public function testTheKeyIsNotInAnyResourceEither(): void
    {
        $client = $this->secretClient();
        ob_start();
        var_dump($client->messages(), $client->otp(), $client->contacts(), $client->wallet());
        $out = (string) ob_get_clean();

        $this->assertStringNotContainsString('sekret_k3y_value', $out);
    }

    public function testTheClientCannotBeSerializedOrCloned(): void
    {
        $client = $this->secretClient();

        $this->expectException(\LogicException::class);
        serialize($client);
    }

    public function testCloningIsRefused(): void
    {
        $this->expectException(\LogicException::class);
        $copy = clone $this->secretClient();
        unset($copy);
    }

    public function testTheKeyStillGoesInTheAuthorizationHeader(): void
    {
        $this->http->reply(200, ['wallet' => ['currency' => 'TZS']]);
        $this->secretClient()->wallet()->balance();

        $this->assertSame('Bearer ' . self::KEY, $this->http->requests[0]['headers']['Authorization']);
    }

    public function testAnErrorNeverCarriesTheKeyOrTheRequestContent(): void
    {
        $this->http->reply(422, $this->error('invalid_code', false, 'invalid', 'code'));
        try {
            $this->secretClient()->otp()->verify(['to' => '255700000001', 'code' => '918273']);
            $this->fail('expected an error');
        } catch (GhalaException $e) {
            $seen = $e->getMessage() . print_r($e, true) . $e->getTraceAsString();
            $this->assertStringNotContainsString('sekret_k3y_value', $seen);
            $this->assertStringNotContainsString('918273', $seen);
        }
    }

    public function testASendErrorDoesNotEchoTheMessageText(): void
    {
        $this->http->reply(400, $this->error('unknown_field', false, 'invalid', 'bodi'));
        try {
            $this->secretClient()->messages()->send(['channel' => 'sms', 'from' => 'ACME', 'to' => ['255700000001'], 'text' => 'private words 55123']);
            $this->fail('expected an error');
        } catch (GhalaException $e) {
            $this->assertStringNotContainsString('private words', $e->getMessage() . print_r($e, true));
        }
    }

    public function testAKeyThatCouldBreakAHeaderIsRefused(): void
    {
        $refused = 0;
        foreach (['ghala_test_a b', "ghala_test_a\nX-Evil: 1", "ghala_test_a\rb", "ghala_test_a\tb", "ghala_test_a\u{e9}"] as $key) {
            try {
                new Ghala($key, ['transport' => $this->http]);
            } catch (\InvalidArgumentException) {
                ++$refused;
            }
        }
        $this->assertSame(5, $refused);
    }

    public function testATrailingNewlineFromAnEnvFileIsTrimmed(): void
    {
        $this->http->reply(200, ['wallet' => ['currency' => 'TZS']]);
        (new Ghala("ghala_test_abc\n", ['transport' => $this->http]))->wallet()->balance();

        $this->assertSame('Bearer ghala_test_abc', $this->http->requests[0]['headers']['Authorization']);
    }

    public function testAnIdWithPathCharactersCannotChangeThePath(): void
    {
        $this->http->reply(200, ['id' => 'x']);
        $this->http->reply(200, ['id' => 'x']);
        $this->http->reply(204, []);
        $client = $this->secretClient();
        $client->messages()->get('../wallet');
        $client->contacts()->get('x?y=z');
        $client->contacts()->delete('a/b#c');

        $this->assertTrue(str_ends_with($this->http->requests[0]['url'], '/v1/messages/..%2Fwallet'));
        $this->assertTrue(str_ends_with($this->http->requests[1]['url'], '/v1/contacts/x%3Fy%3Dz'));
        $this->assertTrue(str_ends_with($this->http->requests[2]['url'], '/v1/contacts/a%2Fb%23c'));
    }

    public function testAnIdempotencyKeyThatCouldBreakAHeaderIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->secretClient()->messages()->send(
            ['channel' => 'sms', 'from' => 'ACME', 'to' => ['255700000001'], 'text' => 'Hi'],
            "k1\r\nX-Evil: 1",
        );
    }

    public function testANonObjectAnswerIsAnErrorOrEmptyNeverACrash(): void
    {
        foreach (['"just a string"', '12', 'null', "\xff\xfe not utf8"] as $body) {
            $this->http->replyRaw(200, $body);
            try {
                $this->secretClient()->wallet()->balance();
            } catch (\Throwable $e) {
                $this->assertInstanceOf(GhalaException::class, $e, 'raw parse error leaked for ' . $body);
            }
        }
        $this->assertTrue(true);
    }

    public function testNoTlsCheckIsSwitchedOff(): void
    {
        foreach (glob(__DIR__ . '/../src/{,*/,*/*/}*.php', GLOB_BRACE) ?: [] as $file) {
            $code = (string) file_get_contents($file);
            $this->assertSame(0, preg_match('/VERIFYPEER\s*=>\s*(false|0)|VERIFYHOST\s*=>\s*(false|0)/', $code), $file);
        }
    }
}
