<?php

declare(strict_types=1);

namespace Ghala;

/**
 * One page of a list. Lists answer {data, has_more, next_cursor}.
 *
 * @implements \IteratorAggregate<int, array<string, mixed>>
 */
final class Page implements \IteratorAggregate, \Countable
{
    /**
     * @param list<array<string, mixed>> $items
     * @param \Closure(string): Page|null $next Fetches the page after this one.
     */
    public function __construct(
        public readonly array $items,
        public readonly bool $hasMore,
        public readonly ?string $nextCursor,
        private readonly ?\Closure $next = null,
    ) {
    }

    /**
     * @param array<string, mixed>        $body
     * @param \Closure(string): Page|null $next
     */
    public static function fromBody(array $body, ?\Closure $next = null): self
    {
        $items = $body['data'] ?? $body['items'] ?? [];
        $cursor = isset($body['next_cursor']) && is_string($body['next_cursor']) && $body['next_cursor'] !== ''
            ? $body['next_cursor']
            : null;

        return new self(
            is_array($items) ? array_values($items) : [],
            (bool) ($body['has_more'] ?? $cursor !== null),
            $cursor,
            $next,
        );
    }

    public function hasNextPage(): bool
    {
        return $this->hasMore && $this->nextCursor !== null && $this->next !== null;
    }

    public function nextPage(): ?self
    {
        return $this->hasNextPage() ? ($this->next)($this->nextCursor) : null;
    }

    /**
     * Every item on this page and every page after it, fetched as you go.
     *
     * @return \Generator<int, array<string, mixed>>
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

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return count($this->items);
    }
}
