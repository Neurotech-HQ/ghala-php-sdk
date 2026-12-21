<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Meta;
use Ghala\Model;

final class LedgerEntry extends Model
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $id,
        public readonly string $kind,
        /** Negative for a charge, positive for a top-up. */
        public readonly int $amountMinor,
        public readonly int $balanceAfterMinor,
        public readonly ?string $memo,
        public readonly ?string $createdAt,
        public readonly ?string $referenceType,
        public readonly ?string $referenceId,
        array $raw = [],
        ?Meta $meta = null,
    ) {
        parent::__construct($raw, $meta);
    }

    public static function fromArray(array $raw, ?Meta $meta = null): static
    {
        return new static(
            id: (string) ($raw['id'] ?? ''),
            kind: (string) ($raw['kind'] ?? ''),
            amountMinor: self::int($raw, 'amount_minor') ?? 0,
            balanceAfterMinor: self::int($raw, 'balance_after_minor') ?? 0,
            memo: self::str($raw, 'memo'),
            createdAt: self::str($raw, 'created_at'),
            referenceType: self::str($raw, 'reference_type'),
            referenceId: self::str($raw, 'reference_id'),
            raw: $raw,
            meta: $meta,
        );
    }
}
