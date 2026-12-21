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
        if (isset($params['to']) && !is_array($params['to'])) {
            $params['to'] = [(string) $params['to']];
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
