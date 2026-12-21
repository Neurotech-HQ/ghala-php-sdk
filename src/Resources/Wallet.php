<?php

declare(strict_types=1);

namespace Ghala\Resources;

use Ghala\Page;

/** The prepaid wallet. Money is an integer in minor units, in fields ending _minor. */
final class Wallet extends Resource
{
    /**
     * The balance. Needs wallet:read. `available_minor` is what can still be spent.
     *
     * @return array<string, mixed>
     */
    public function balance(): array
    {
        return $this->client->request('GET', '/v1/wallet');
    }

    /**
     * Every charge and top-up, newest first.
     *
     * @param array<string, mixed> $query
     */
    public function ledger(array $query = []): Page
    {
        return $this->page('/v1/wallet/ledger', $query);
    }
}
