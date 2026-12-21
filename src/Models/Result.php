<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Meta;
use Ghala\Model;

/** An answer with no fixed shape of its own, such as an import report or an empty delete. */
final class Result extends Model
{
    public static function fromArray(array $raw, ?Meta $meta = null): static
    {
        return new static($raw, $meta);
    }
}
