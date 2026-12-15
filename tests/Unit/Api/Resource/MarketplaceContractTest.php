<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\AwbClient;
use AppForge\EmagWooCommerce\Api\Resource\CategoryClient;
use AppForge\EmagWooCommerce\Api\Resource\DocumentationClient;
use AppForge\EmagWooCommerce\Api\Resource\OrderClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Exceptions\RateLimitException;
use AppForge\EmagWooCommerce\Http\HttpResponse;

final class MarketplaceContractTest extends ResourceClientTestCase
{
    public function test_missing_status_is_never_success(): void
    {
        $this->http->queueResponse(new HttpResponse(200, [], '{"results":[]}'));
        $this->expectException(ApiException::class);
        $this->factory->forAccount($this->account)->request('vat', 'read');
    }

    public function test_throttle_carries_retry_after_without_replaying_writes(): void
    {
        $this->http->queueResponse(new HttpResponse(429, ['Retry-After' => '75'], '{"message":"Slow down"}'));
        try {
            $this->factory->forAccount($this->account)->request('awb', 'save');
            self::fail('Expected rate limiting');
        } catch (RateLimitException $error) {
            self::assertSame(75, $error->retryAfterSeconds());
            self::assertCount(1, $this->http->recordedRequests());
        }
    }

    public function test_bulk_limits_reject_before_transport(): void
    {
        foreach ([array_fill(0, 51, ['id' => 1]), ['attributes' => array_fill(0, 4001, 'v')]] as $batch) {
            try {
                $this->factory->forAccount($this->account)->request('product_offer', 'save', $batch);
                self::fail('Expected oversize rejection');
            } catch (ApiException $error) {
                self::assertStringContainsString('batch limit', $error->getMessage());
            }
        }
        self::assertCount(0, $this->http->recordedRequests());
    }

    public function test_eans_are_split_without_truncating_leading_zeroes(): void
    {
        $this->queueFixture('documentation-find-by-eans.json');
        $this->queueFixture('documentation-find-by-eans.json');
        $codes = array_map(static fn(int $value): string => sprintf('%08d', $value), range(1, 101));
        $rows = (new DocumentationClient($this->factory))->findByEans($this->account, $codes);
        self::assertCount(2, $rows);
        $requests = $this->http->recordedRequests();
        self::assertCount(2, $requests);
        self::assertStringContainsString('00000101', $requests[1]->url);
    }

    public function test_category_language_and_value_page_are_distinct_cache_keys(): void
    {
        $client = new CategoryClient($this->factory, $this->cache, $this->clock);
        foreach ([1, 2] as $page) {
            $this->queueFixture('category-read.json');
            $rows = $client->read($this->account, 506, $page, 10, 'HU');
            self::assertTrue($rows[0]->isEanRequired);
            self::assertSame([38], $rows[0]->familyTypes[0]->characteristics);
        }
        $request = $this->http->recordedRequests()[1];
        self::assertStringEndsWith('/category/read?language=hu', $request->url);
        parse_str($request->body, $body);
        self::assertSame(['id' => 506, 'valuesCurrentPage' => 2, 'valuesPerPage' => 10], json_decode($body['data'], true));
    }

    public function test_json_error_cannot_be_downloaded_as_a_pdf(): void
    {
        $this->queueFixture('error-envelope.json');
        $this->expectException(ApiException::class);
        (new AwbClient($this->factory))->readPdf($this->account, 1);
    }

    public function test_fbe_order_cannot_be_updated_or_sent_to_transport(): void
    {
        $this->expectException(ApiException::class);
        (new OrderClient($this->factory))->save($this->account, ['type' => 2, 'status' => 3, 'id' => 1]);
    }

    public function test_warranty_requires_an_order_line(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new OrderClient($this->factory))->saveAttachment($this->account, [
            'order_type' => 2, 'order_id' => 17, 'url' => 'https://example.test/warranty.pdf', 'type' => 3,
        ]);
    }

    public function test_read_limits_are_endpoint_specific(): void
    {
        $api = $this->factory->forAccount($this->account);
        foreach (['locality' => 100, 'order' => 100, 'invoice' => 1000, 'customer-invoice' => 1000] as $key => $limit) {
            $this->http->queueResponse(new HttpResponse(200, [], '{"isError":false,"results":[]}'));
            $api->request($key, 'read', ['currentPage' => 0, 'itemsPerPage' => 4000]);
            $requests = $this->http->recordedRequests();
            parse_str(end($requests)->body, $post);
            self::assertSame(['currentPage' => 1, 'itemsPerPage' => $limit], json_decode($post['data'], true));
        }
    }
}
