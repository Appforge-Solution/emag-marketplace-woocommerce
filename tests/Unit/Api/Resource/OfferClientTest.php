<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\OfferClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;

final class OfferClientTest extends ResourceClientTestCase
{
    public function test_save_returns_first_result_row(): void
    {
        $this->queueFixture('offer-save.json');
        $client = new OfferClient($this->factory);

        $result = $client->save($this->account, [
            'id' => 101,
            'sale_price' => 99.99,
            'stock' => [['warehouse_id' => 1, 'value' => 3]],
            'handling_time' => [['warehouse_id' => 1, 'value' => 1]],
            'status' => 1,
            'vat_id' => 1,
            'currency_type' => 'EUR',
        ]);

        self::assertSame(101, $result['id']);
        $recorded = $this->http->recordedRequests();
        parse_str($recorded[0]->body, $parsed);
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode((string) ($parsed['data'] ?? ''), true);
        self::assertSame(99.99, $decoded['sale_price']);
        self::assertSame('EUR', $decoded['currency_type']);
    }

    public function test_save_propagates_api_error(): void
    {
        $this->queueFixture('error-envelope.json');
        $client = new OfferClient($this->factory);

        $this->expectException(ApiException::class);
        $client->save($this->account, ['id' => 101]);
    }
}
