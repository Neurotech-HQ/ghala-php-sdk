<?php

declare(strict_types=1);

namespace Ghala\Tests\Support;

use Ghala\GhalaException;
use Ghala\Http\Response;
use Ghala\Http\Transport;

/** Answers from a queue and records every request. No network. */
final class FakeTransport implements Transport
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: ?string}> */
    public array $requests = [];
    /** @var list<Response|GhalaException> */
    private array $queue = [];

    /** @param array<string, mixed> $body @param array<string, string> $headers */
    public function reply(int $status, array $body = [], array $headers = []): self
    {
        $this->queue[] = new Response($status, array_change_key_case($headers, CASE_LOWER), $body === [] ? '' : json_encode($body, JSON_THROW_ON_ERROR));

        return $this;
    }

    public function replyRaw(int $status, string $body): self
    {
        $this->queue[] = new Response($status, [], $body);

        return $this;
    }

    public function fail(GhalaException $e): self
    {
        $this->queue[] = $e;

        return $this;
    }

    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): Response
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];
        $next = array_shift($this->queue);
        if ($next === null) {
            throw new \LogicException('FakeTransport has no answer queued for ' . $method . ' ' . $url);
        }
        if ($next instanceof GhalaException) {
            throw $next;
        }

        return $next;
    }

    /** @return array<string, mixed> */
    public function jsonBody(int $index = 0): array
    {
        return json_decode((string) $this->requests[$index]['body'], true, 512, JSON_THROW_ON_ERROR);
    }
}
