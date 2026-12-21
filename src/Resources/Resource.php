<?php

declare(strict_types=1);

namespace Ghala\Resources;

use Ghala\Ghala;
use Ghala\Model;
use Ghala\Page;

abstract class Resource
{
    public function __construct(protected readonly Ghala $client)
    {
    }

    /**
     * One call, answered as a model of the given class.
     *
     * @template M of Model
     * @param class-string<M>           $model
     * @param array<string, mixed>      $query
     * @param array<string, mixed>|null $body
     * @return M
     */
    protected function call(
        string $model,
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        bool $idempotent = false,
        ?string $idempotencyKey = null,
    ): Model {
        [$data, $meta] = $this->client->requestWithMeta($method, $path, $query, $body, $idempotent, $idempotencyKey);

        return $model::fromArray($data, $meta);
    }

    /**
     * A list call that knows how to fetch its next page.
     *
     * @template M of Model
     * @param class-string<M>      $model
     * @param array<string, mixed> $query
     * @return Page<M>
     */
    protected function page(string $model, string $path, array $query): Page
    {
        [$body, $meta] = $this->client->requestWithMeta('GET', $path, $query);

        return Page::fromBody(
            $body,
            $model,
            fn (string $cursor): Page => $this->page($model, $path, ['cursor' => $cursor] + $query),
            $meta,
        );
    }
}
