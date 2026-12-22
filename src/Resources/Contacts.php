<?php

declare(strict_types=1);

namespace Ghala\Resources;

use Ghala\Models\Contact;
use Ghala\Models\Result;
use Ghala\Page;

final class Contacts extends Resource
{
    /**
     * Creates a contact, or merges into the one with the same number. Needs contacts:write.
     * `wasCreated()` on the answer tells the two apart.
     *
     * ['phone' => '255712345678', 'name' => 'Customer name', 'attributes' => ['city' => 'Dar es Salaam']]
     *
     * @param array<string, mixed> $params
     */
    public function create(array $params): Contact
    {
        return $this->call(Contact::class, 'POST', '/v1/contacts', [], self::body($params));
    }

    /**
     * Imports up to 10,000 rows. A row without a phone is reported in `failures`, not refused whole.
     *
     * ['contacts' => [['phone' => '...', 'name' => '...'], ...], 'group_id' => '...']
     *
     * @param array<string, mixed> $params
     */
    public function import(array $params): Result
    {
        return $this->call(Result::class, 'POST', '/v1/contacts/import', [], $params);
    }

    /**
     * @param array<string, mixed> $query
     * @return Page<Contact>
     */
    public function list(array $query = []): Page
    {
        return $this->page(Contact::class, '/v1/contacts', $query);
    }

    /**
     * Every contact that matches, across pages.
     *
     * @param array<string, mixed> $query
     * @return \Generator<int, Contact>
     */
    public function each(array $query = []): \Generator
    {
        return $this->list($query)->autoPaginate();
    }

    public function get(string $id): Contact
    {
        return $this->call(Contact::class, 'GET', '/v1/contacts/' . rawurlencode($id));
    }

    /**
     * @param array<string, mixed> $params
     */
    public function update(string $id, array $params): Contact
    {
        return $this->call(Contact::class, 'PUT', '/v1/contacts/' . rawurlencode($id), [], self::body($params));
    }

    public function delete(string $id): Result
    {
        return $this->call(Result::class, 'DELETE', '/v1/contacts/' . rawurlencode($id));
    }

    /**
     * An empty `attributes` array would be sent as the JSON list `[]`, which the API refuses. It is an object.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private static function body(array $params): array
    {
        if (isset($params['attributes']) && $params['attributes'] === []) {
            $params['attributes'] = new \stdClass();
        }

        return $params;
    }
}
