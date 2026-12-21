<?php

declare(strict_types=1);

namespace Ghala\Tests;

use Ghala\Ghala;
use Ghala\Tests\Support\FakeTransport;
use PHPUnit\Framework\TestCase;

abstract class GhalaTestCase extends TestCase
{
    protected FakeTransport $http;
    /** @var list<float> Pauses the client asked for. */
    protected array $slept = [];
    private string|false $savedUrl = false;
    private string|false $savedKey = false;

    protected function setUp(): void
    {
        // A run against another host (GHALA_API_URL) must not change what the offline tests expect.
        $this->savedUrl = getenv('GHALA_API_URL');
        $this->savedKey = getenv('GHALA_KEY');
        putenv('GHALA_API_URL');
        putenv('GHALA_KEY');
        // The CLI also copies the environment into these two arrays, and the client reads them as a fallback.
        unset($_ENV['GHALA_API_URL'], $_ENV['GHALA_KEY'], $_SERVER['GHALA_API_URL'], $_SERVER['GHALA_KEY']);
        $this->http = new FakeTransport();
        $this->slept = [];
    }

    protected function tearDown(): void
    {
        putenv($this->savedUrl === false ? 'GHALA_API_URL' : 'GHALA_API_URL=' . $this->savedUrl);
        putenv($this->savedKey === false ? 'GHALA_KEY' : 'GHALA_KEY=' . $this->savedKey);
    }

    protected function client(int $maxRetries = 2): Ghala
    {
        return new Ghala('ghala_test_abc123_secretsecretsecret', [
            'transport' => $this->http,
            'max_retries' => $maxRetries,
            'sleeper' => function (float $seconds): void {
                $this->slept[] = $seconds;
            },
        ]);
    }

    /** @return array<string, mixed> */
    protected function error(string $code, bool $retryable, string $type = 'invalid', ?string $field = null): array
    {
        return [
            'code' => $code,
            'message' => 'reason text',
            'error' => array_filter([
                'type' => $type,
                'code' => $code,
                'reason' => 'reason text',
                'field' => $field,
                'retryable' => $retryable,
                'request_id' => 'req_123',
            ], static fn ($v): bool => $v !== null),
        ];
    }
}
