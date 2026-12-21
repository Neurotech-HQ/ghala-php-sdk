<?php

declare(strict_types=1);

namespace Ghala;

/**
 * Thrown for every failed call. Branch on errorCode(), never on getMessage():
 * the message is for people and is reworded freely.
 */
class GhalaException extends \RuntimeException
{
    /**
     * @param array<string, mixed> $raw The decoded error body, when there was one.
     */
    public function __construct(
        string $message,
        private readonly string $errorCode = 'unknown',
        private readonly int $status = 0,
        private readonly bool $retryable = false,
        private readonly ?string $field = null,
        private readonly ?string $requestId = null,
        private readonly ?int $retryAfter = null,
        private readonly ?string $idempotencyKey = null,
        private readonly array $raw = [],
        ?\Throwable $previous = null,
        private readonly ?RateLimit $rateLimit = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    /**
     * Builds the exception from a decoded error envelope.
     *
     * @param array<string, mixed> $body
     */
    public static function fromResponse(
        int $status,
        array $body,
        ?string $requestId = null,
        ?int $retryAfter = null,
        ?string $idempotencyKey = null,
        ?RateLimit $rateLimit = null,
    ): self {
        $error = is_array($body['error'] ?? null) ? $body['error'] : [];
        $code = (string) ($error['code'] ?? $body['code'] ?? 'unknown');
        $message = (string) ($error['reason'] ?? $body['message'] ?? "Ghala answered HTTP {$status}");

        return new self(
            $message,
            $code,
            $status,
            (bool) ($error['retryable'] ?? false),
            isset($error['field']) ? (string) $error['field'] : null,
            isset($error['request_id']) ? (string) $error['request_id'] : $requestId,
            $retryAfter,
            $idempotencyKey,
            $body,
            null,
            $rateLimit,
        );
    }

    /** The request budget at the time of the failure, when Ghala sent it. */
    public function rateLimit(): ?RateLimit
    {
        return $this->rateLimit;
    }

    /** The stable error code, such as insufficient_funds. */
    public function errorCode(): string
    {
        return $this->errorCode;
    }

    /** The HTTP status, or 0 when the request never got an answer. */
    public function status(): int
    {
        return $this->status;
    }

    /** True only when repeating the same request could work. */
    public function retryable(): bool
    {
        return $this->retryable;
    }

    /** The input to mark, when the error names one. */
    public function field(): ?string
    {
        return $this->field;
    }

    /** Quote this to Ghala support. */
    public function requestId(): ?string
    {
        return $this->requestId;
    }

    /** Seconds to wait, from Retry-After. */
    public function retryAfter(): ?int
    {
        return $this->retryAfter;
    }

    /** The key the failed send used. Pass it back when you retry yourself. */
    public function idempotencyKey(): ?string
    {
        return $this->idempotencyKey;
    }

    /** @return array<string, mixed> */
    public function raw(): array
    {
        return $this->raw;
    }
}
