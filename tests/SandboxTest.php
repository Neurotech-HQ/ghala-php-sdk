<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\Ghala;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Sends through the real API with a test key: free, and nothing reaches a phone.
 * Skipped unless GHALA_TEST_KEY is set.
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
            $this->markTestSkipped('GHALA_TEST_KEY must be a test key.');
        }

        return new Ghala($key);
    }

    public function testASandboxSendAnswersAndReplaysOnTheSameKey(): void
    {
        $client = $this->client();
        $params = ['channel' => 'sms', 'from' => 'GHALA', 'to' => '255712345678', 'text' => 'SDK sandbox check'];
        $key = 'sdk-sandbox-' . bin2hex(random_bytes(8));

        $first = $client->messages()->send($params, $key);
        $again = $client->messages()->send($params, $key);

        $this->assertNotEmpty($first['job_id']);
        $this->assertSame($first['job_id'], $again['job_id']);
    }
}
