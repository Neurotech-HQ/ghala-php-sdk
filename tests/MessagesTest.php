<?php

declare(strict_types=1);

namespace Ghala\Tests;

final class MessagesTest extends GhalaTestCase
{
    public function testASingleNumberBecomesAListAndTypeDefaultsToText(): void
    {
        $this->http->reply(201, ['job_id' => 'j1', 'status' => 'sent', 'messages' => []]);

        $this->client()->messages()->send([
            'channel' => 'sms',
            'from' => 'MYSHOP',
            'to' => '+255700000000',
            'text' => 'Your order 1042 is ready.',
        ], 'order-1042-ready');

        $request = $this->http->requests[0];
        $this->assertSame('POST', $request['method']);
        $this->assertSame('https://api.ghala.io/v1/messages', $request['url']);
        $this->assertSame('application/json', $request['headers']['Content-Type']);
        $this->assertSame([
            'channel' => 'sms',
            'from' => 'MYSHOP',
            'to' => ['+255700000000'],
            'text' => 'Your order 1042 is ready.',
            'type' => 'text',
        ], $this->http->jsonBody());
    }

    public function testATemplateSendKeepsItsShape(): void
    {
        $this->http->reply(201, ['job_id' => 'j1']);
        $this->client()->messages()->send([
            'channel' => 'whatsapp',
            'to' => ['255712345678', '255754000111'],
            'template' => ['name' => 'order_update', 'language' => 'en', 'params' => ['Customer name', '1042']],
        ]);

        $body = $this->http->jsonBody();
        $this->assertSame('template', $body['type']);
        $this->assertSame(['255712345678', '255754000111'], $body['to']);
        $this->assertSame('order_update', $body['template']['name']);
    }

    public function testAnExplicitTypeIsNotOverwritten(): void
    {
        $this->http->reply(201, ['job_id' => 'j1']);
        $this->client()->messages()->send([
            'channel' => 'instagram',
            'to' => '17841400123456789',
            'type' => 'quick_replies',
            'text' => 'Which size?',
        ]);

        $this->assertSame('quick_replies', $this->http->jsonBody()['type']);
    }

    public function testGetAndTemplatesUseTheirPaths(): void
    {
        $this->http->reply(200, ['id' => 'abc'])->reply(200, ['data' => []]);
        $this->client()->messages()->get('a b/c');
        $this->client()->messages()->templates(['limit' => 10]);

        $this->assertSame('https://api.ghala.io/v1/messages/a%20b%2Fc', $this->http->requests[0]['url']);
        $this->assertSame('https://api.ghala.io/v1/messages/templates?limit=10', $this->http->requests[1]['url']);
    }
}
