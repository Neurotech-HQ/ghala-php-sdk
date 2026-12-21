<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Model;

final class Message extends Model
{
    public readonly string $id;
    public readonly string $phone;
    public readonly string $channel;
    /** queued, sent, delivered, read, failed, expired, received or unknown. */
    public readonly string $status;
    public readonly ?string $body;
    public readonly ?string $from;
    public readonly int $parts;
    public readonly int $priceMinor;
    /** True when a test key sent it through the sandbox. */
    public readonly bool $test;
    /** outbound or inbound. */
    public readonly string $direction;
    public readonly ?string $error;
    public readonly ?string $createdAt;
    public readonly ?string $submittedAt;
    public readonly ?string $deliveredAt;

    protected function hydrate(array $raw): void
    {
        $this->id = (string) ($raw['id'] ?? '');
        $this->phone = (string) ($raw['phone'] ?? '');
        $this->channel = (string) ($raw['channel'] ?? '');
        $this->status = (string) ($raw['status'] ?? '');
        $this->body = self::str($raw, 'body');
        $this->from = self::str($raw, 'from') ?? self::str($raw, 'sender_id');
        $this->parts = self::int($raw, 'parts') ?? 0;
        $this->priceMinor = self::int($raw, 'price_minor') ?? 0;
        $this->test = (bool) ($raw['test'] ?? false);
        $this->direction = (string) ($raw['direction'] ?? '');
        $this->error = self::str($raw, 'error');
        $this->createdAt = self::str($raw, 'created_at');
        $this->submittedAt = self::str($raw, 'submitted_at');
        $this->deliveredAt = self::str($raw, 'delivered_at');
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
