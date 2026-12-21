<?php

declare(strict_types=1);

namespace Ghala\Resources;

use Ghala\Models\LedgerEntry;
use Ghala\Models\WalletBalance;
use Ghala\Page;

/** The prepaid wallet. Money is an integer in minor units, in fields ending Minor or _minor. */
final class Wallet extends Resource
{
    /** The balance. Needs wallet:read. `availableMinor` is what can still be spent. */
    public function balance(): WalletBalance
    {
        return $this->call(WalletBalance::class, 'GET', '/v1/wallet');
    }

    /**
     * Every charge and top-up, newest first.
     *
     * @param array<string, mixed> $query
     * @return Page<LedgerEntry>
     */
    public function ledger(array $query = []): Page
    {
        return $this->page(LedgerEntry::class, '/v1/wallet/ledger', $query);
    }
}
