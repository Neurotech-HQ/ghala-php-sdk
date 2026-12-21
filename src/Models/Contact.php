<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Model;

final class Contact extends Model
{
    public readonly string $id;
    public readonly string $phone;
    public readonly ?string $name;
    public readonly ?string $email;
    /** @var array<string, mixed> */
    public readonly array $attributes;
    public readonly ?string $optedInAt;
    public readonly ?string $optInSource;
    public readonly ?string $createdAt;
    public readonly ?string $updatedAt;

    protected function hydrate(array $raw): void
    {
        $this->id = (string) ($raw['id'] ?? '');
        $this->phone = (string) ($raw['phone'] ?? '');
        $this->name = self::str($raw, 'name');
        $this->email = self::str($raw, 'email');
        $this->attributes = self::arr($raw, 'attributes');
        $this->optedInAt = self::str($raw, 'opted_in_at');
        $this->optInSource = self::str($raw, 'opt_in_source');
        $this->createdAt = self::str($raw, 'created_at');
        $this->updatedAt = self::str($raw, 'updated_at');
    }

    /** True when the call made this contact, false when it merged into an existing one. Only on create(). */
    public function wasCreated(): bool
    {
        return $this->meta?->status === 201;
    }
}
