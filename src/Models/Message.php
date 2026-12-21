<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Meta;
use Ghala\Model;

final class Message extends Model
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $phone,
        public readonly string $channel,
        /** queued, sent, delivered, read, failed, expired, received or unknown. */
        public readonly string $status,
        public readonly ?string $body,
        public readonly ?string $from,
        public readonly int $parts,
        public readonly int $priceMinor,
        /** True when a test key sent it through the sandbox. */
        public readonly bool $test,
        /** outbound or inbound. */
        public readonly string $direction,
        public readonly ?string $error,
        public readonly ?string $createdAt,
        public readonly ?string $submittedAt,
        public readonly ?string $deliveredAt,
        public readonly ?string $readAt,
        public readonly ?string $failedAt,
        public readonly ?string $campaignId,
        public readonly ?string $requestId,
        public readonly ?string $providerMessageId,
        /** True when it went through the real sandbox, not the simulator. */
        public readonly bool $sandbox,
        array $raw = [],
        ?Meta $meta = null,
    ) {
        parent::__construct($raw, $meta);
    }

    public static function fromArray(array $raw, ?Meta $meta = null): static
    {
        return new static(
            id: (string) ($raw['id'] ?? ''),
            phone: (string) ($raw['phone'] ?? ''),
            channel: (string) ($raw['channel'] ?? ''),
            status: (string) ($raw['status'] ?? ''),
            body: self::str($raw, 'body'),
            from: self::str($raw, 'from') ?? self::str($raw, 'sender_id'),
            parts: self::int($raw, 'parts') ?? 0,
            priceMinor: self::int($raw, 'price_minor') ?? 0,
            test: (bool) ($raw['test'] ?? false),
            direction: (string) ($raw['direction'] ?? ''),
            error: self::str($raw, 'error'),
            createdAt: self::str($raw, 'created_at'),
            submittedAt: self::str($raw, 'submitted_at'),
            deliveredAt: self::str($raw, 'delivered_at'),
            readAt: self::str($raw, 'read_at'),
            failedAt: self::str($raw, 'failed_at'),
            campaignId: self::str($raw, 'campaign_id'),
            requestId: self::str($raw, 'request_id'),
            providerMessageId: self::str($raw, 'provider_message_id'),
            sandbox: (bool) ($raw['sandbox'] ?? false),
            raw: $raw,
            meta: $meta,
        );
    }

    public function isDelivered(): bool
    {
        return $this->status === 'delivered' || $this->status === 'read';
    }

    public function isFailed(): bool
    {
        return $this->status === 'failed' || $this->status === 'expired';
    }
}
