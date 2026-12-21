<?php

declare(strict_types=1);

namespace Ghala;

/** A verified webhook delivery. */
final class WebhookEvent
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public readonly string $type,
        public readonly string $deliveryId,
        public readonly ?string $occurredAt,
        public readonly array $data,
    ) {
    }

    /** The message or top-up the event is about. For message events this is the message's `id`. */
    public function id(): ?string
    {
        return isset($this->data['id']) ? (string) $this->data['id'] : null;
    }

    public function isMessageEvent(): bool
    {
        return str_starts_with($this->type, 'message.');
    }

    public function isDelivered(): bool
    {
        return $this->type === 'message.delivered';
    }

    public function isFailed(): bool
    {
        return $this->type === 'message.failed';
    }

    public function isReceived(): bool
    {
        return $this->type === 'message.received';
    }

    public function isTopUp(): bool
    {
        return $this->type === 'wallet.topped_up';
    }

    /** True for a message sent with a test key. */
    public function isTest(): bool
    {
        return (bool) ($this->data['test'] ?? false);
    }
}
