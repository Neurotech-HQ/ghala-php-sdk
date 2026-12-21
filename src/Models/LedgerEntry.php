<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Model;

final class LedgerEntry extends Model
{
    public readonly string $id;
    public readonly string $kind;
    /** Negative for a charge, positive for a top-up. */
    public readonly int $amountMinor;
    public readonly int $balanceAfterMinor;
    public readonly ?string $memo;
    public readonly ?string $createdAt;

    protected function hydrate(array $raw): void
    {
        $this->id = (string) ($raw['id'] ?? '');
        $this->kind = (string) ($raw['kind'] ?? '');
        $this->amountMinor = self::int($raw, 'amount_minor') ?? 0;
        $this->balanceAfterMinor = self::int($raw, 'balance_after_minor') ?? 0;
        $this->memo = self::str($raw, 'memo');
        $this->createdAt = self::str($raw, 'created_at');
    }
}
