<?php

declare(strict_types=1);

namespace Ghala\Models;

use Ghala\Model;

final class SendResult extends Model
{
    /** Empty for a channel that answers without one. */
    public readonly string $jobId;
    public readonly string $status;
    /** @var list<Message> */
    public readonly array $messages;
    /** @var list<string> Numbers Ghala could not read as phone numbers. */
    public readonly array $invalid;
    /** @var list<string> Numbers that opted out. Nothing was sent to them and nothing was charged. */
    public readonly array $suppressed;
    /** @var list<string> Numbers listed twice in `to`. They were sent once. */
    public readonly array $duplicates;
    public readonly int $parts;
    public readonly int $chargedMinor;

    protected function hydrate(array $raw): void
    {
        $this->jobId = (string) ($raw['job_id'] ?? '');
        $this->status = (string) ($raw['status'] ?? '');
        $this->messages = array_values(array_map(
            static fn ($row): Message => new Message(is_array($row) ? $row : []),
            self::arr($raw, 'messages'),
        ));
        $this->invalid = array_values(array_map('strval', self::arr($raw, 'invalid')));
        $this->suppressed = array_values(array_map('strval', self::arr($raw, 'suppressed')));
        $this->duplicates = array_values(array_map('strval', self::arr($raw, 'duplicates')));
        $this->parts = self::int($raw, 'parts') ?? 0;
        $this->chargedMinor = self::int($raw, 'charged_minor') ?? 0;
    }
}
