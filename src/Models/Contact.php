<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Meta;
use Ghala\Model;

final class Contact extends Model
{
    /**
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $phone,
        public readonly ?string $name,
        public readonly ?string $email,
        public readonly array $attributes,
        public readonly ?string $optedInAt,
        public readonly ?string $optInSource,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
        /** Why messages to this number are held back, when they are. */
        public readonly ?string $suppression,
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
            name: self::str($raw, 'name'),
            email: self::str($raw, 'email'),
            attributes: self::arr($raw, 'attributes'),
            optedInAt: self::str($raw, 'opted_in_at'),
            optInSource: self::str($raw, 'opt_in_source'),
            createdAt: self::str($raw, 'created_at'),
            updatedAt: self::str($raw, 'updated_at'),
            suppression: self::str($raw, 'suppression'),
            raw: $raw,
            meta: $meta,
        );
    }

    /** True when the call made this contact, false when it merged into an existing one. Only on create(). */
    public function wasCreated(): bool
    {
        return $this->meta?->status === 201;
    }
}
