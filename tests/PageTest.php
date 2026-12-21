<?php

declare(strict_types=1);

namespace Ghala\Tests;

final class PageTest extends GhalaTestCase
{
    public function testAutoPaginateWalksEveryPage(): void
    {
        $this->http
            ->reply(200, ['data' => [['id' => 'a'], ['id' => 'b']], 'has_more' => true, 'next_cursor' => 'c1'])
            ->reply(200, ['data' => [['id' => 'c']], 'has_more' => false]);

        $ids = [];
        foreach ($this->client()->messages()->each(['status' => 'failed']) as $message) {
            $ids[] = $message->id;
        }

        $this->assertSame(['a', 'b', 'c'], $ids);
        $this->assertCount(2, $this->http->requests);
        $this->assertSame('https://api.ghala.io/v1/messages?status=failed', $this->http->requests[0]['url']);
        $this->assertSame('https://api.ghala.io/v1/messages?cursor=c1&status=failed', $this->http->requests[1]['url']);
    }

    public function testAPageKnowsItself(): void
    {
        $this->http->reply(200, ['data' => [['id' => 'a']], 'has_more' => false]);
        $page = $this->client()->contacts()->list();

        $this->assertCount(1, $page);
        $this->assertFalse($page->hasNextPage());
        $this->assertNull($page->nextPage());
        $items = iterator_to_array($page);
        $this->assertInstanceOf(\Ghala\Models\Contact::class, $items[0]);
        $this->assertSame('a', $items[0]->id);
        $this->assertSame('a', $items[0]['id']);
    }

    public function testCommerceStyleItemsAreReadToo(): void
    {
        $this->http->reply(200, ['items' => [['id' => 'p']], 'has_more' => false]);
        $this->assertCount(1, $this->client()->wallet()->ledger());
    }
}
