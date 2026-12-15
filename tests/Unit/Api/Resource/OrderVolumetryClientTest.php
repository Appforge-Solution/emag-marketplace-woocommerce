<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\OrderVolumetryClient;

final class OrderVolumetryClientTest extends ResourceClientTestCase
{
    public function test_read_posts_filters_and_returns_rows(): void
    {
        $this->queueFixture('order-volumetry-read.json');
        $client = new OrderVolumetryClient($this->factory);

        $rows = $client->read($this->account, ['order_id' => 1001]);

        self::assertCount(1, $rows);
        self::assertSame(1.2, $rows[0]['volumetric_data'][0]['weight']);
        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/order/volumetry/read', $recorded[0]->url);
    }
}
