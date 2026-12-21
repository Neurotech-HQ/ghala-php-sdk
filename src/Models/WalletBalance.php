<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Model;

/** Money is an integer in minor units. `availableMinor` is what can still be spent. */
final class WalletBalance extends Model
{
    public readonly string $currency;
    public readonly int $balanceMinor;
    public readonly int $reservedMinor;
    public readonly int $availableMinor;
    public readonly int $rateMinorPerPart;

    protected function hydrate(array $raw): void
    {
        $wallet = self::arr($raw, 'wallet');
        $this->currency = (string) ($wallet['currency'] ?? '');
        $this->balanceMinor = self::int($wallet, 'balance_minor') ?? 0;
        $this->reservedMinor = self::int($wallet, 'reserved_minor') ?? 0;
        $this->availableMinor = self::int($wallet, 'available_minor') ?? 0;
        $this->rateMinorPerPart = self::int($raw, 'rate_minor_per_part') ?? 0;
    }
}
