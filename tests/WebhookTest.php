<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\GhalaException;
use Ghala\Webhook;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test_secret';
    private const TIMESTAMP = '1764352602';
    private const BODY = '{"event":"message.delivered","occurred_at":"2026-11-28T17:54:53.338Z","data":{"id":"beed6233-06e0-4805-aba8-c506fe88ab88","status":"delivered","channel":"sms","to":"255712345678","test":true}}';
    // Computed apart from this SDK, with Python's hmac, over "{timestamp}.{body}".
    private const SIGNATURE = 'sha256=c75bf14e965381f946d555b3b2c29686f6dbb8b3929cab5b20f9c0f10097216d';

    /** @return array<string, string> */
    private function headers(): array
    {
        return [
            'X-Ghala-Event' => 'message.delivered',
            'X-Ghala-Delivery' => '4b65e28e-7b5b-41ab-bd1c-618fbb7adc58',
            'X-Ghala-Timestamp' => self::TIMESTAMP,
            'X-Ghala-Signature' => self::SIGNATURE,
        ];
    }

    private function assertRejected(callable $call): void
    {
        try {
            $call();
            $this->fail('expected the delivery to be refused');
        } catch (GhalaException $e) {
            $this->assertSame('webhook_verification', $e->errorCode());
        }
    }

    public function testAValidDeliveryIsParsed(): void
    {
        $event = Webhook::verify(self::BODY, $this->headers(), self::SECRET, 300, 1764352700);

        $this->assertSame('message.delivered', $event->type);
        $this->assertSame('4b65e28e-7b5b-41ab-bd1c-618fbb7adc58', $event->deliveryId);
        $this->assertSame('beed6233-06e0-4805-aba8-c506fe88ab88', $event->id());
        $this->assertTrue($event->isDelivered());
        $this->assertTrue($event->isMessageEvent());
        $this->assertTrue($event->isTest());
        $this->assertFalse($event->isFailed());
        $this->assertSame('delivered', $event->data['status']);
    }

    public function testHeaderNamesInAnyCasing(): void
    {
        $lower = array_change_key_case($this->headers(), CASE_LOWER);
        $event = Webhook::verify(self::BODY, $lower, self::SECRET, 300, 1764352700);

        $this->assertSame('message.delivered', $event->type);
    }

    public function testAChangedBodyIsRefused(): void
    {
        $this->assertRejected(fn () => Webhook::verify(str_replace('delivered', 'failed', self::BODY), $this->headers(), self::SECRET, 300, 1764352700));
        // Re-encoding the same JSON changes the bytes, which is why the raw body must be used.
        $reencoded = json_encode(json_decode(self::BODY, true), JSON_PRETTY_PRINT);
        $this->assertRejected(fn () => Webhook::verify((string) $reencoded, $this->headers(), self::SECRET, 300, 1764352700));
    }

    public function testAWrongSecretIsRefused(): void
    {
        $this->assertRejected(fn () => Webhook::verify(self::BODY, $this->headers(), 'whsec_other', 300, 1764352700));
        $this->assertRejected(fn () => Webhook::verify(self::BODY, $this->headers(), '', 300, 1764352700));
    }

    public function testAnOldTimestampIsRefused(): void
    {
        $this->assertRejected(fn () => Webhook::verify(self::BODY, $this->headers(), self::SECRET, 300, 1764352602 + 301));
        // The edge still passes.
        $event = Webhook::verify(self::BODY, $this->headers(), self::SECRET, 300, 1764352602 + 300);
        $this->assertSame('message.delivered', $event->type);
    }

    public function testMissingOrBadHeadersAreRefused(): void
    {
        $noSignature = $this->headers();
        unset($noSignature['X-Ghala-Signature']);
        $this->assertRejected(fn () => Webhook::verify(self::BODY, $noSignature, self::SECRET, 300, 1764352700));

        $badTime = $this->headers();
        $badTime['X-Ghala-Timestamp'] = 'soon';
        $this->assertRejected(fn () => Webhook::verify(self::BODY, $badTime, self::SECRET, 300, 1764352700));

        $this->assertRejected(fn () => Webhook::verify(self::BODY, [], self::SECRET, 300, 1764352700));
    }
}
