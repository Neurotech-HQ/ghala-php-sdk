<?php

declare(strict_types=1);

namespace Ghala\Tests;

final class ContactsWalletTest extends GhalaTestCase
{
    public function testContactCalls(): void
    {
        $this->http
            ->reply(201, ['id' => 'c1'])
            ->reply(200, ['id' => 'c1'])
            ->reply(200, ['id' => 'c1'])
            ->reply(200, ['id' => 'c1'])
            ->reply(200, ['imported' => 1]);

        $contacts = $this->client()->contacts();
        $contacts->create(['phone' => '255712345678', 'name' => 'Customer name']);
        $contacts->get('c1');
        $contacts->update('c1', ['name' => 'New name']);
        $contacts->delete('c1');
        $contacts->import(['contacts' => [['phone' => '255712345678']]]);

        $seen = array_map(static fn (array $r): string => $r['method'] . ' ' . $r['url'], $this->http->requests);
        $this->assertSame([
            'POST https://api.ghala.io/v1/contacts',
            'GET https://api.ghala.io/v1/contacts/c1',
            'PUT https://api.ghala.io/v1/contacts/c1',
            'DELETE https://api.ghala.io/v1/contacts/c1',
            'POST https://api.ghala.io/v1/contacts/import',
        ], $seen);
    }

    public function testWalletBalance(): void
    {
        $this->http->reply(200, ['wallet' => ['balance_minor' => 5000000, 'available_minor' => 4788000]]);
        $balance = $this->client()->wallet()->balance();

        $this->assertSame(4788000, $balance['wallet']['available_minor']);
    }
}
