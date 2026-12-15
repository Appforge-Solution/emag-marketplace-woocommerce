<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\DocumentationClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;

final class DocumentationClientTest extends ResourceClientTestCase
{
    public function test_find_by_eans_returns_rows(): void
    {
        $this->queueFixture('documentation-find-by-eans.json');
        $client = new DocumentationClient($this->factory);

        $rows = $client->findByEans($this->account, ['5941234567890']);

        self::assertCount(1, $rows);
        self::assertSame('DXYZ12345', $rows[0]['part_number_key']);

        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/documentation/find_by_eans?', $recorded[0]->url);
        self::assertSame('GET', $recorded[0]->method);
        parse_str(parse_url($recorded[0]->url, PHP_URL_QUERY), $decoded);
        self::assertSame(['5941234567890'], $decoded['eans']);
    }

    public function test_find_by_eans_propagates_api_error(): void
    {
        $this->queueFixture('error-envelope.json');
        $client = new DocumentationClient($this->factory);

        $this->expectException(ApiException::class);
        $client->findByEans($this->account, ['invalid']);
    }
}
