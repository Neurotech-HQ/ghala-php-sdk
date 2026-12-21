<?php

declare(strict_types=1);

namespace Ghala\Resources;

use Ghala\Page;

final class Contacts extends Resource
{
    /**
     * Creates a contact, or merges into the one with the same number. Needs contacts:write.
     *
     * ['phone' => '255712345678', 'name' => 'Customer name', 'attributes' => ['city' => 'Dar es Salaam']]
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function create(array $params): array
    {
        return $this->client->request('POST', '/v1/contacts', [], $params);
    }

    /**
     * Imports up to 10,000 rows. A row without a phone is reported in `failures`, not refused whole.
     *
     * ['contacts' => [['phone' => '...', 'name' => '...'], ...], 'group_id' => '...']
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function import(array $params): array
    {
        return $this->client->request('POST', '/v1/contacts/import', [], $params);
    }

    /**
     * @param array<string, mixed> $query
     */
    public function list(array $query = []): Page
    {
        return $this->page('/v1/contacts', $query);
    }

    /**
     * Every contact that matches, across pages.
     *
     * @param array<string, mixed> $query
     * @return \Generator<int, array<string, mixed>>
     */
    public function each(array $query = []): \Generator
    {
        return $this->list($query)->autoPaginate();
    }

    /** @return array<string, mixed> */
    public function get(string $id): array
    {
        return $this->client->request('GET', '/v1/contacts/' . rawurlencode($id));
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function update(string $id, array $params): array
    {
        return $this->client->request('PUT', '/v1/contacts/' . rawurlencode($id), [], $params);
    }

    /** @return array<string, mixed> */
    public function delete(string $id): array
    {
        return $this->client->request('DELETE', '/v1/contacts/' . rawurlencode($id));
    }
}
