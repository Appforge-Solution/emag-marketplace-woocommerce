<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\RmaClient;

final class RmaClientTest extends ResourceClientTestCase
{
    public function test_read_posts_filters_and_pagination(): void
    {
        $this->queueFixture('rma-read.json');
        $client = new RmaClient($this->factory);

        $rows = $client->read($this->account, ['request_status' => 2], 2, 50);

        self::assertCount(1, $rows);
        self::assertSame(500001, $rows[0]['emag_id']);
        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/rma/read', $recorded[0]->url);
    }

    public function test_count_returns_noOfItems(): void
    {
        $this->queueFixture('rma-count.json');
        $client = new RmaClient($this->factory);
        self::assertSame(3, $client->count($this->account));
    }

    public function test_save_returns_first_row(): void
    {
        $this->queueFixture('rma-read.json');
        $client = new RmaClient($this->factory);
        $result = $client->save($this->account, ['emag_id' => 500001, 'order_id' => 1001, 'type' => 3, 'request_status' => 3]);
        self::assertSame(500001, $result['emag_id']);
    }
}
