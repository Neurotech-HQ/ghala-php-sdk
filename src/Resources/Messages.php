<?php

declare(strict_types=1);

namespace Ghala\Resources;

use Ghala\Models\Message;
use Ghala\Models\Result;
use Ghala\Models\SendResult;
use Ghala\Page;

/** One send for every channel: POST /v1/messages. */
final class Messages extends Resource
{
    /**
     * Sends one message body to up to 1,000 numbers.
     *
     * SMS:       ['channel' => 'sms', 'from' => 'MYSHOP', 'to' => '255712345678', 'text' => 'Your order is ready.']
     * WhatsApp:  ['channel' => 'whatsapp', 'to' => [...], 'type' => 'template',
     *             'template' => ['name' => 'order_update', 'language' => 'en', 'params' => ['Amani', '1042']]]
     *
     * `to` may be one number or a list. `type` defaults to text when you give `text`, and to template when you
     * give `template`. Pass an idempotency key tied to what you send for ('order-1042-ready'): a retry with the
     * same key never sends twice. Without one the SDK makes a key, and reuses it on its own retries.
     *
     * @param array<string, mixed> $params
     */
    public function send(array $params, ?string $idempotencyKey = null): SendResult
    {
        if (isset($params['to'])) {
            $params['to'] = self::recipients($params['to']);
        }
        if (!isset($params['type'])) {
            if (isset($params['template'])) {
                $params['type'] = 'template';
            } elseif (isset($params['text'])) {
                $params['type'] = 'text';
            }
        }

        return $this->call(SendResult::class, 'POST', '/v1/messages', [], $params, true, $idempotencyKey);
    }

    /**
     * One number, a list, a Laravel collection or any iterable, as a plain list of strings. A filtered array keeps
     * its old keys, and sent as is it would become a JSON object, so the keys are dropped.
     *
     * @return list<string>
     */
    private static function recipients(mixed $to): array
    {
        if (is_object($to) && method_exists($to, 'toArray')) {
            $to = $to->toArray();
        } elseif ($to instanceof \Traversable) {
            $to = iterator_to_array($to, false);
        }
        if (!is_array($to)) {
            return [(string) $to];
        }

        return array_values(array_map(static fn ($number): string => (string) $number, $to));
    }

    /**
     * Message history, newest first. Filters: status, channel, phone, campaign_id, since, until, limit, cursor.
     *
     * @param array<string, mixed> $query
     * @return Page<Message>
     */
    public function list(array $query = []): Page
    {
        return $this->page(Message::class, '/v1/messages', $query);
    }

    /**
     * Every message that matches, across pages.
     *
     * @param array<string, mixed> $query
     * @return \Generator<int, Message>
     */
    public function each(array $query = []): \Generator
    {
        return $this->list($query)->autoPaginate();
    }

    /**
     * One message, with its status.
     */
    public function get(string $id): Message
    {
        return $this->call(Message::class, 'GET', '/v1/messages/' . rawurlencode($id));
    }

    /**
     * The WhatsApp templates you can send.
     *
     * @param array<string, mixed> $query
     */
    public function templates(array $query = []): Result
    {
        return $this->call(Result::class, 'GET', '/v1/messages/templates', $query);
    }
}
