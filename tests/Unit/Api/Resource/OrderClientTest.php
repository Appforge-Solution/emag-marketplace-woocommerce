<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\OrderClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;

final class OrderClientTest extends ResourceClientTestCase
{
    public function test_read_sends_pagination_and_filters(): void
    {
        $this->queueFixture('order-read.json');
        $client = new OrderClient($this->factory);

        $rows = $client->read($this->account, ['status' => [1, 2]], 3, 50);

        self::assertCount(2, $rows);
        self::assertSame(1001, $rows[0]['id']);

        $recorded = $this->http->recordedRequests();
        self::assertCount(1, $recorded);
        self::assertStringContainsString('/order/read', $recorded[0]->url);

        parse_str($recorded[0]->body, $parsed);
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) ($parsed['data'] ?? ''), true);
        self::assertSame(3, $decoded['currentPage']);
        self::assertSame(50, $decoded['itemsPerPage']);
        self::assertSame([1, 2], $decoded['status']);
    }

    public function test_count_returns_no_of_items(): void
    {
        $this->queueFixture('order-count.json');
        $client = new OrderClient($this->factory);

        self::assertSame(17, $client->count($this->account));
    }

    public function test_save_returns_first_result_row(): void
    {
        $this->queueFixture('order-save.json');
        $client = new OrderClient($this->factory);

        $result = $client->save($this->account, ['id' => 1001, 'status' => 3, 'type' => 3, 'payment_mode_id' => 1, 'products' => [['id' => 2, 'quantity' => 1, 'sale_price' => 20, 'status' => 1]]]);

        self::assertSame(1001, $result['id']);
        self::assertSame(3, $result['status']);
    }

    public function test_acknowledge_hits_acknowledge_action_with_id(): void
    {
        $this->queueFixture('order-acknowledge.json');
        $client = new OrderClient($this->factory);

        $client->acknowledge($this->account, 1001);

        $recorded = $this->http->recordedRequests();
        self::assertCount(1, $recorded);
        self::assertStringContainsString('/order/acknowledge/1001', $recorded[0]->url);
    }

    public function test_unlock_courier_hits_unlock_courier(): void
    {
        $this->queueFixture('order-acknowledge.json');
        $client = new OrderClient($this->factory);

        $client->unlockCourier($this->account, 1002);

        $recorded = $this->http->recordedRequests();
        self::assertCount(1, $recorded);
        self::assertStringContainsString('/order/1002/unlock-courier', $recorded[0]->url);

        parse_str($recorded[0]->body, $parsed);
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) ($parsed['data'] ?? ''), true);
        self::assertSame([], $decoded);
    }

    public function test_read_propagates_api_error(): void
    {
        $this->queueFixture('error-envelope.json');
        $client = new OrderClient($this->factory);

        $this->expectException(ApiException::class);
        $client->read($this->account);
    }
}
