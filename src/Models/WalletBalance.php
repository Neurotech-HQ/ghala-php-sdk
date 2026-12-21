<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Meta;
use Ghala\Model;

/** Money is an integer in minor units. `availableMinor` is what can still be spent. */
final class WalletBalance extends Model
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $currency,
        public readonly int $balanceMinor,
        public readonly int $reservedMinor,
        public readonly int $availableMinor,
        public readonly int $rateMinorPerPart,
        array $raw = [],
        ?Meta $meta = null,
    ) {
        parent::__construct($raw, $meta);
    }

    public static function fromArray(array $raw, ?Meta $meta = null): static
    {
        return new static(
            currency: (string) (self::arr($raw, 'wallet')['currency'] ?? ''),
            balanceMinor: self::int(self::arr($raw, 'wallet'), 'balance_minor') ?? 0,
            reservedMinor: self::int(self::arr($raw, 'wallet'), 'reserved_minor') ?? 0,
            availableMinor: self::int(self::arr($raw, 'wallet'), 'available_minor') ?? 0,
            rateMinorPerPart: self::int($raw, 'rate_minor_per_part') ?? 0,
            raw: $raw,
            meta: $meta,
        );
    }
}
