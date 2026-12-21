<?php

declare(strict_types=1);

namespace Ghala;

/**
 * An answer from Ghala. Read it as an object ($result->jobId) or as the array the API sent ($result['job_id']).
 * A field the API adds later is already in the array, before the SDK has a property for it.
 *
 * @implements \ArrayAccess<string, mixed>
 */
abstract class Model implements \ArrayAccess, \JsonSerializable
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        private readonly array $raw = [],
        public readonly ?Meta $meta = null,
    ) {
    }

    /**
     * Builds the model from the array the API sent.
     *
     * @param array<string, mixed> $raw
     */
    abstract public static function fromArray(array $raw, ?Meta $meta = null): static;

    /** @return array<string, mixed> The answer exactly as the API sent it. */
    public function toArray(): array
    {
        return $this->raw;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->raw;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->raw[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->raw[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \LogicException('A Ghala answer is read-only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('A Ghala answer is read-only.');
    }

    /** @param array<string, mixed> $raw */
    protected static function str(array $raw, string $key): ?string
    {
        return isset($raw[$key]) && is_scalar($raw[$key]) ? (string) $raw[$key] : null;
    }

    /** @param array<string, mixed> $raw */
    protected static function int(array $raw, string $key): ?int
    {
        return isset($raw[$key]) && is_numeric($raw[$key]) ? (int) $raw[$key] : null;
    }

    /**
     * @param array<string, mixed> $raw
     * @return array<string, mixed>
     */
    protected static function arr(array $raw, string $key): array
    {
        return isset($raw[$key]) && is_array($raw[$key]) ? $raw[$key] : [];
    }
}
