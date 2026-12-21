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

    protected function setUp(): void
    {
        $this->http = new FakeTransport();
        $this->slept = [];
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
