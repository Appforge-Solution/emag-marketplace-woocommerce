<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\OfferStockClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;

final class OfferStockClientTest extends ResourceClientTestCase
{
    public function test_save_hits_offer_stock_with_id_in_url(): void
    {
        $this->queueFixture('offer-stock-save.json');
        $client = new OfferStockClient($this->factory);

        $client->save($this->account, 12345, 7);

        $recorded = $this->http->recordedRequests();
        self::assertCount(1, $recorded);
        self::assertStringContainsString('/offer_stock/12345', $recorded[0]->url);

        self::assertSame('PATCH', $recorded[0]->method);
        self::assertSame('application/json', $recorded[0]->headers['Content-Type']);
        $decoded = json_decode($recorded[0]->body, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame([
            'stock' => [
                ['warehouse_id' => 1, 'value' => 7],
            ],
        ], $decoded);
    }

    public function test_save_supports_custom_warehouse(): void
    {
        $this->queueFixture('offer-stock-save.json');
        $client = new OfferStockClient($this->factory);

        $client->save($this->account, 77, 3, 5);

        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/offer_stock/77', $recorded[0]->url);

        self::assertSame('PATCH', $recorded[0]->method);
        self::assertSame('application/json', $recorded[0]->headers['Content-Type']);
        $decoded = json_decode($recorded[0]->body, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(5, $decoded['stock'][0]['warehouse_id']);
        self::assertSame(3, $decoded['stock'][0]['value']);
    }

    public function test_save_propagates_api_error(): void
    {
        $this->queueFixture('error-envelope.json');
        $client = new OfferStockClient($this->factory);

        $this->expectException(ApiException::class);
        $client->save($this->account, 1, 1);
    }
}
