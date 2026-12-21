<?php

declare(strict_types=1);

namespace Ghala\Http;

interface Transport
{
    /**
     * Sends one request and returns whatever answer came back, errors included.
     * Throws \Ghala\GhalaException with code network_error or timeout when no answer came.
     *
     * @param array<string, string> $headers
     */
    public function send(string $method, string $url, array $headers, ?string $body, float $timeout): Response;
}
