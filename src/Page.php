<?php

declare(strict_types=1);

namespace Ghala;

/**
 * One page of a list. Lists answer {data, has_more, next_cursor}. Each item is a model of the list's kind
 * (a Message, a Contact, a LedgerEntry), readable as an object or as an array.
 *
 * @template T of Model
 * @implements \IteratorAggregate<int, T>
 */
final class Page implements \IteratorAggregate, \Countable
{
    /**
     * @param list<T> $items
     * @param \Closure(string): Page<T>|null $next Fetches the page after this one.
     */
    public function __construct(
        public readonly array $items,
        public readonly bool $hasMore,
        public readonly ?string $nextCursor,
        private readonly ?\Closure $next = null,
        public readonly ?Meta $meta = null,
    ) {
    }

    /**
     * @template M of Model
     * @param array<string, mixed>           $body
     * @param class-string<M>                $model
     * @param \Closure(string): Page<M>|null $next
     * @return Page<M>
     */
    public static function fromBody(array $body, string $model, ?\Closure $next = null, ?Meta $meta = null): self
    {
        $items = $body['data'] ?? $body['items'] ?? [];
        $cursor = isset($body['next_cursor']) && is_string($body['next_cursor']) && $body['next_cursor'] !== ''
            ? $body['next_cursor']
            : null;

        $rows = [];
        foreach (is_array($items) ? $items : [] as $row) {
            $rows[] = $model::fromArray(is_array($row) ? $row : []);
        }

        return new self($rows, (bool) ($body['has_more'] ?? $cursor !== null), $cursor, $next, $meta);
    }

    public function hasNextPage(): bool
    {
        return $this->hasMore && $this->nextCursor !== null && $this->next !== null;
    }

    /**
     * @return Page<T>|null
     */
    public function nextPage(): ?self
    {
        return $this->hasNextPage() ? ($this->next)($this->nextCursor) : null;
    }

    /**
     * Every item on this page and every page after it, fetched as you go.
     *
     * @return \Generator<int, T>
     */
    public function autoPaginate(): \Generator
    {
        $page = $this;
        while ($page !== null) {
            foreach ($page->items as $item) {
                yield $item;
            }
            $page = $page->nextPage();
        }
    }

    /** @return \ArrayIterator<int, T> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }
}
