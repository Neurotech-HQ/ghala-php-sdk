<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\GhalaException;
use Ghala\Models\Contact;
use Ghala\Models\Message;
use Ghala\Models\OtpSent;
use Ghala\Models\OtpVerified;
use Ghala\Models\SendResult;
use Ghala\Models\WalletBalance;

final class ModelsTest extends GhalaTestCase
{
    public function testASendAnswersWithATypedResult(): void
    {
        $this->http->reply(201, [
            'job_id' => 'job_1',
            'status' => 'queued',
            'messages' => [['id' => 'm1', 'phone' => '255712345678', 'channel' => 'sms', 'status' => 'queued', 'parts' => 1, 'price_minor' => 20000, 'test' => true]],
            'invalid' => ['abc'],
            'suppressed' => [],
            'duplicates' => [],
            'parts' => 1,
            'charged_minor' => 20000,
            'something_new' => 'kept',
        ]);

        $result = $this->client()->messages()->send(['channel' => 'sms', 'from' => 'ACME', 'to' => '255712345678', 'text' => 'Hi']);

        $this->assertInstanceOf(SendResult::class, $result);
        $this->assertSame('job_1', $result->jobId);
        $this->assertSame(20000, $result->chargedMinor);
        $this->assertSame(['abc'], $result->invalid);
        $this->assertInstanceOf(Message::class, $result->messages[0]);
        $this->assertTrue($result->messages[0]->test);
        $this->assertSame(20000, $result->messages[0]->priceMinor);
        // The array form still works, and keeps fields the SDK has no property for yet.
        $this->assertSame('job_1', $result['job_id']);
        $this->assertSame('kept', $result['something_new']);
        $this->assertSame('kept', $result->toArray()['something_new']);
    }

    public function testAnswersAreReadOnly(): void
    {
        $this->http->reply(200, ['id' => 'c1', 'phone' => '255712345678']);
        $contact = $this->client()->contacts()->get('c1');

        $this->expectException(\LogicException::class);
        $contact['phone'] = 'x';
    }

    public function testMessageStatusHelpers(): void
    {
        $this->assertTrue((Message::fromArray(['status' => 'delivered']))->isDelivered());
        $this->assertTrue((Message::fromArray(['status' => 'read']))->isDelivered());
        $this->assertTrue((Message::fromArray(['status' => 'expired']))->isFailed());
        $this->assertFalse((Message::fromArray(['status' => 'queued']))->isFailed());
    }

    public function testContactWasCreatedOrMerged(): void
    {
        $this->http->reply(201, ['id' => 'c1', 'phone' => '255712345678', 'attributes' => ['city' => 'Dar']])->reply(200, ['id' => 'c1']);
        $created = $this->client()->contacts()->create(['phone' => '255712345678']);
        $merged = $this->client()->contacts()->create(['phone' => '255712345678']);

        $this->assertInstanceOf(Contact::class, $created);
        $this->assertTrue($created->wasCreated());
        $this->assertFalse($merged->wasCreated());
        $this->assertSame(['city' => 'Dar'], $created->attributes);
    }

    public function testWalletBalanceReadsTheNestedWallet(): void
    {
        $this->http->reply(200, ['wallet' => ['currency' => 'TZS', 'balance_minor' => 5000000, 'reserved_minor' => 212000, 'available_minor' => 4788000], 'rate_minor_per_part' => 20000]);
        $balance = $this->client()->wallet()->balance();

        $this->assertInstanceOf(WalletBalance::class, $balance);
        $this->assertSame('TZS', $balance->currency);
        $this->assertSame(4788000, $balance->availableMinor);
        $this->assertSame(20000, $balance->rateMinorPerPart);
        $this->assertSame(4788000, $balance['wallet']['available_minor']);
    }

    public function testOtpModels(): void
    {
        $this->http
            ->reply(201, ['otp_id' => 'o1', 'expires_at' => '2026-12-21T12:00:00Z', 'channels' => [['channel' => 'sms', 'status' => 'sent']]])
            ->reply(200, ['otp_id' => 'o1', 'verified' => true, 'purpose' => 'login', 'identifier' => '255712345678', 'channel' => 'sms', 'verified_at' => '2026-12-21T11:59:00Z']);

        $sent = $this->client()->otp()->send(['identifier' => '255712345678', 'purpose' => 'login']);
        $checked = $this->client()->otp()->verify(['otp_id' => $sent->otpId, 'code' => '482913']);

        $this->assertInstanceOf(OtpSent::class, $sent);
        $this->assertSame('o1', $sent->otpId);
        $this->assertSame('sms', $sent->channels[0]['channel']);
        $this->assertInstanceOf(OtpVerified::class, $checked);
        $this->assertTrue($checked->verified);
    }

    public function testMissingFieldsDoNotBreakTheModel(): void
    {
        $send = SendResult::fromArray([]);
        $this->assertSame('', $send->jobId);
        $this->assertSame([], $send->messages);
        $this->assertSame(0, $send->chargedMinor);
    }

    public function testMetaCarriesStatusRequestIdReplayAndRateLimit(): void
    {
        $this->http->reply(201, ['job_id' => 'j1'], [
            'X-Request-Id' => 'req_9',
            'Idempotency-Replayed' => 'true',
            'X-RateLimit-Limit' => '600',
            'X-RateLimit-Remaining' => '598',
            'X-RateLimit-Reset' => '1766318400',
        ]);

        $result = $this->client()->messages()->send(['channel' => 'sms', 'from' => 'ACME', 'to' => '255712345678', 'text' => 'Hi'], 'k-9');
        $meta = $result->meta;

        $this->assertSame(201, $meta->status);
        $this->assertSame('req_9', $meta->requestId);
        $this->assertSame('k-9', $meta->idempotencyKey);
        $this->assertTrue($meta->replayed);
        $this->assertSame(600, $meta->rateLimit->limit);
        $this->assertSame(598, $meta->rateLimit->remaining);
        $this->assertSame(1766318400, $meta->rateLimit->resetsAt);
    }

    public function testMetaWhenNothingIsSaid(): void
    {
        $this->http->reply(200, ['wallet' => []]);
        $meta = $this->client()->wallet()->balance()->meta;

        $this->assertFalse($meta->replayed);
        $this->assertNull($meta->rateLimit);
        $this->assertNull($meta->idempotencyKey);
    }

    public function testAPageCarriesMeta(): void
    {
        $this->http->reply(200, ['data' => [], 'has_more' => false], ['X-RateLimit-Limit' => '600', 'X-RateLimit-Remaining' => '10', 'X-RateLimit-Reset' => '1766318400']);
        $page = $this->client()->messages()->list();

        $this->assertSame(10, $page->meta->rateLimit->remaining);
    }

    public function testAFailureCarriesTheRateLimit(): void
    {
        $this->http->reply(429, $this->error('rate_limited', true, 'rate_limit'), [
            'Retry-After' => '5',
            'X-RateLimit-Limit' => '600',
            'X-RateLimit-Remaining' => '0',
            'X-RateLimit-Reset' => '1766318400',
        ]);

        try {
            $this->client(0)->contacts()->get('c1');
            $this->fail('expected an exception');
        } catch (GhalaException $e) {
            $this->assertSame(0, $e->rateLimit()->remaining);
            $this->assertSame(5, $e->retryAfter());
        }
    }
}
