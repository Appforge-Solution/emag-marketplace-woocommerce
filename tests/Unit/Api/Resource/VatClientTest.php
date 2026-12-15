<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Dto\VatRate;
use AppForge\EmagWooCommerce\Api\Resource\VatClient;

final class VatClientTest extends ResourceClientTestCase
{
    public function test_cache_miss_fetches_and_caches(): void
    {
        $this->queueFixture('vat-read.json');
        $client = new VatClient($this->factory, $this->cache, $this->clock);

        $result = $client->read($this->account);

        self::assertCount(2, $result);
        self::assertContainsOnlyInstancesOf(VatRate::class, $result);
        self::assertSame(1, $result[0]->id);
        self::assertSame(19.0, $result[0]->value);
        self::assertCount(1, $this->http->recordedRequests());
    }

    public function test_cache_hit_skips_http_call(): void
    {
        $this->queueFixture('vat-read.json');
        $client = new VatClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        // Second call should read from cache, no new HTTP request.
        $result = $client->read($this->account);
        self::assertCount(2, $result);
        self::assertCount(1, $this->http->recordedRequests());
    }

    public function test_expired_cache_refetches(): void
    {
        $this->queueFixture('vat-read.json');
        $client = new VatClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        // TTL is 86400s. Advance beyond it.
        $this->advance(86_401);
        $this->queueFixture('vat-read.json');

        $client = new VatClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        self::assertCount(2, $this->http->recordedRequests());
    }

    public function test_refresh_invalidates_and_refetches(): void
    {
        $this->queueFixture('vat-read.json');
        $client = new VatClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        $this->queueFixture('vat-read.json');
        $client->refresh($this->account);

        self::assertCount(2, $this->http->recordedRequests());
    }
}
