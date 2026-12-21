<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Meta;
use Ghala\Model;

final class SendResult extends Model
{
    /**
     * @param list<Message> $messages
     * @param list<string>  $invalid    Numbers Ghala could not read as phone numbers.
     * @param list<string>  $suppressed Numbers that opted out. Nothing was sent to them and nothing was charged.
     * @param list<string>  $duplicates Numbers listed twice in `to`. They were sent once.
     * @param array<string, mixed> $raw
     */
    public function __construct(
        /** Empty for a channel that answers without one. */
        public readonly string $jobId,
        public readonly string $status,
        public readonly array $messages,
        public readonly array $invalid,
        public readonly array $suppressed,
        public readonly array $duplicates,
        public readonly int $parts,
        public readonly int $chargedMinor,
        array $raw = [],
        ?Meta $meta = null,
    ) {
        parent::__construct($raw, $meta);
    }

    public static function fromArray(array $raw, ?Meta $meta = null): static
    {
        $messages = [];
        foreach (self::arr($raw, 'messages') as $row) {
            $messages[] = Message::fromArray(is_array($row) ? $row : []);
        }

        return new static(
            jobId: (string) ($raw['job_id'] ?? ''),
            status: (string) ($raw['status'] ?? ''),
            messages: $messages,
            invalid: array_values(array_map('strval', self::arr($raw, 'invalid'))),
            suppressed: array_values(array_map('strval', self::arr($raw, 'suppressed'))),
            duplicates: array_values(array_map('strval', self::arr($raw, 'duplicates'))),
            parts: self::int($raw, 'parts') ?? 0,
            chargedMinor: self::int($raw, 'charged_minor') ?? 0,
            raw: $raw,
            meta: $meta,
        );
    }
}
