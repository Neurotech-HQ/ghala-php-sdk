<?php

declare(strict_types=1);

namespace Ghala\Resources;

use Ghala\Ghala;
use Ghala\Page;

abstract class Resource
{
    public function __construct(protected readonly Ghala $client)
    {
    }

    /**
     * A list call that knows how to fetch its next page.
     *
     * @param array<string, mixed> $query
     */
    protected function page(string $path, array $query): Page
    {
        $body = $this->client->request('GET', $path, $query);

        return Page::fromBody($body, fn (string $cursor): Page => $this->page($path, ['cursor' => $cursor] + $query));
    }
}
