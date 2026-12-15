<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\ProductOfferClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;

final class ProductOfferClientTest extends ResourceClientTestCase
{
    public function test_save_returns_first_result_row(): void
    {
        $this->queueFixture('product-offer-save.json');
        $client = new ProductOfferClient($this->factory);

        $result = $client->save($this->account, ['id' => 101]);

        self::assertSame(101, $result['id']);
        self::assertSame('DABCDEFGH', $result['part_number_key']);
        self::assertCount(1, $this->http->recordedRequests());
    }

    public function test_read_paginates_and_returns_rows(): void
    {
        $this->queueFixture('product-offer-read.json');
        $client = new ProductOfferClient($this->factory);

        $rows = $client->read($this->account, 2, 50, ['status' => [1]]);

        self::assertCount(2, $rows);
        self::assertSame(101, $rows[0]['id']);
        $recorded = $this->http->recordedRequests();
        self::assertCount(1, $recorded);
        // The body is form-encoded data=<json>. Decode and inspect.
        parse_str($recorded[0]->body, $parsed);
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) ($parsed['data'] ?? ''), true);
        self::assertSame(2, $decoded['currentPage']);
        self::assertSame(50, $decoded['itemsPerPage']);
        self::assertSame([1], $decoded['status']);
    }

    public function test_count_returns_no_of_items(): void
    {
        $this->queueFixture('product-offer-count.json');
        $client = new ProductOfferClient($this->factory);

        self::assertSame(42, $client->count($this->account));
    }

    public function test_save_propagates_api_error(): void
    {
        $this->queueFixture('error-envelope.json');
        $client = new ProductOfferClient($this->factory);

        $this->expectException(ApiException::class);
        $client->save($this->account, ['id' => 101]);
    }
}
