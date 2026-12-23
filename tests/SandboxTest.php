<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\Ghala;
use Ghala\GhalaException;
use Ghala\Models\Message;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The real API, with a test key: nothing is charged to you and nothing is sent to a customer.
 *
 * Needs GHALA_TEST_KEY (a ghala_test_ key). Tests that send also need GHALA_TEST_PHONE: with the real sandbox on,
 * SMS and WhatsApp really go out, so use a number you own. GHALA_TEST_FROM picks the sender (default GhalaTest).
 * GHALA_API_URL points the run at another host. Without the key every test here is skipped.
 */
#[Group('sandbox')]
final class SandboxTest extends TestCase
{
    private function client(): Ghala
    {
        $key = getenv('GHALA_TEST_KEY');
        if ($key === false || $key === '') {
            $this->markTestSkipped('Set GHALA_TEST_KEY to a ghala_test_ key to run this.');
        }
        if (!str_starts_with($key, 'ghala_test_')) {
            $this->markTestSkipped('GHALA_TEST_KEY must be a test key. A live key is never used here.');
        }

        return new Ghala($key);
    }

    private function phone(): string
    {
        $phone = getenv('GHALA_TEST_PHONE');
        if ($phone === false || $phone === '') {
            $this->markTestSkipped('Set GHALA_TEST_PHONE to a number you own to run the tests that send.');
        }

        return $phone;
    }

    /** @return array<string, mixed> */
    private function sms(string $text = 'Ghala SDK sandbox check'): array
    {
        return ['channel' => 'sms', 'from' => getenv('GHALA_TEST_FROM') ?: 'GhalaTest', 'to' => $this->phone(), 'text' => $text];
    }

    /**
     * Runs a call. A sandbox cap or a paused sandbox is not a bug in the SDK: skip. Anything else, a missing scope included, fails.
     *
     * @template T
     * @param callable(): T $call
     * @return T
     */
    private function guard(callable $call): mixed
    {
        try {
            return $call();
        } catch (GhalaException $e) {
            if (in_array($e->errorCode(), ['sandbox_cap_reached', 'sandbox_recipient_cap_reached', 'sandbox_paused', 'otp_not_on'], true)) {
                $this->markTestSkipped("The sandbox said {$e->errorCode()}: {$e->getMessage()}");
            }
            throw $e;
        }
    }

    /** One real send is shared by the tests below, so the daily sandbox cap is spent once. */
    private static ?string $sharedKey = null;
    private static mixed $sharedSend = null;

    private function sharedSend(Ghala $client): mixed
    {
        if (self::$sharedSend === null) {
            self::$sharedKey = 'sdk_sandbox-' . bin2hex(random_bytes(8));
            self::$sharedSend = $this->guard(fn () => $client->messages()->send($this->sms(), self::$sharedKey));
        }

        return self::$sharedSend;
    }

    public function testASendAnswersAndAReplayOnTheSameKeySendsNothingNew(): void
    {
        $client = $this->client();
        $first = $this->sharedSend($client);
        $key = (string) self::$sharedKey;
        $again = $client->messages()->send($this->sms(), $key);

        $this->assertNotSame('', $first->jobId);
        $this->assertFalse($first->meta->replayed);
        $this->assertSame($key, $first->meta->idempotencyKey);
        $this->assertNotEmpty($first->meta->requestId);
        $this->assertNotEmpty($first->messages);
        $this->assertTrue($first->messages[0]->test);

        $this->assertSame($first->jobId, $again->jobId);
        $this->assertTrue($again->meta->replayed);
    }

    public function testTheSameKeyWithADifferentBodyIsRefused(): void
    {
        $client = $this->client();
        $this->sharedSend($client);
        $key = (string) self::$sharedKey;

        try {
            $client->messages()->send($this->sms('second'), $key);
            $this->fail('expected idempotency_key_reused');
        } catch (GhalaException $e) {
            $this->assertSame('idempotency_key_reused', $e->errorCode());
            $this->assertSame(409, $e->status());
            $this->assertFalse($e->retryable());
        }
    }

    public function testAnUnknownFieldIsRefusedWithItsName(): void
    {
        $client = $this->client();

        try {
            $client->messages()->send($this->sms() + ['not_a_field' => 1]);
            $this->fail('expected unknown_field');
        } catch (GhalaException $e) {
            $this->assertSame(400, $e->status());
            $this->assertSame('unknown_field', $e->errorCode());
            $this->assertFalse($e->retryable());
            $this->assertNotEmpty($e->requestId());
        }
    }

    public function testASentMessageCanBeReadBackAndListed(): void
    {
        $client = $this->client();
        $sent = $this->sharedSend($client);

        $message = $client->messages()->get($sent->messages[0]->id);
        $this->assertInstanceOf(Message::class, $message);
        $this->assertSame($sent->messages[0]->id, $message->id);
        $this->assertTrue($message->test);

        $page = $client->messages()->list(['limit' => 5]);
        $this->assertGreaterThanOrEqual(1, count($page));
        $this->assertNotNull($page->meta->rateLimit);
        $this->assertGreaterThan(0, $page->meta->rateLimit->limit);
    }

    public function testAWrongOtpCodeIsInvalidCode(): void
    {
        $client = $this->client();
        $sent = $this->guard(fn () => $client->otp()->send(['identifier' => $this->phone(), 'channels' => ['sms'], 'purpose' => 'sdk_sandbox']));
        $this->assertNotSame('', $sent->otpId);

        try {
            $client->otp()->verify(['otp_id' => $sent->otpId, 'code' => '000000']);
            $this->fail('expected invalid_code');
        } catch (GhalaException $e) {
            $this->assertSame('invalid_code', $e->errorCode());
            $this->assertSame(422, $e->status());
        }
    }

    public function testAContactIsCreatedMergedUpdatedReadAndDeleted(): void
    {
        $client = $this->client();
        // A made-up number, so no real person's contact is touched. Nothing is ever sent to it.
        $phone = '255700' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $created = $this->guard(fn () => $client->contacts()->create(['phone' => $phone, 'name' => 'SDK sandbox']));
        try {
            $this->assertTrue($created->wasCreated());
            $this->assertNotSame('', $created->id);

            $merged = $client->contacts()->create(['phone' => $phone, 'name' => 'SDK sandbox merged']);
            $this->assertFalse($merged->wasCreated());
            $this->assertSame($created->id, $merged->id);

            $updated = $client->contacts()->update($created->id, ['phone' => $phone, 'name' => 'SDK sandbox renamed']);
            $this->assertSame('SDK sandbox renamed', $updated->name);
            $this->assertSame('SDK sandbox renamed', $client->contacts()->get($created->id)->name);
        } finally {
            $client->contacts()->delete($created->id);
        }

        try {
            $client->contacts()->get($created->id);
            $this->fail('the contact should be gone');
        } catch (GhalaException $e) {
            $this->assertSame(404, $e->status());
        }
    }

    public function testTheWalletAnswers(): void
    {
        $client = $this->client();
        $balance = $this->guard(fn () => $client->wallet()->balance());

        $this->assertNotSame('', $balance->currency);
        $this->assertGreaterThanOrEqual(0, $balance->availableMinor);

        $ledger = $client->wallet()->ledger(['limit' => 3]);
        $this->assertLessThanOrEqual(3, count($ledger));
    }
}
