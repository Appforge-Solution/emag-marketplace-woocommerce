<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Dto\Locality;
use AppForge\EmagWooCommerce\Api\Resource\LocalityClient;

final class LocalityClientTest extends ResourceClientTestCase
{
    public function test_cache_miss_fetches_and_caches(): void
    {
        $this->queueFixture('locality-read.json');
        $client = new LocalityClient($this->factory, $this->cache, $this->clock);

        $result = $client->read($this->account);
        self::assertCount(2, $result);
        self::assertContainsOnlyInstancesOf(Locality::class, $result);
    }

    public function test_cache_hit_skips_http_call(): void
    {
        $this->queueFixture('locality-read.json');
        $client = new LocalityClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);
        $client->read($this->account);
        self::assertCount(1, $this->http->recordedRequests());
    }

    public function test_expired_cache_refetches(): void
    {
        $this->queueFixture('locality-read.json');
        $client = new LocalityClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        // Locality TTL is 72h (259200s).
        $this->advance(259_201);
        $this->queueFixture('locality-read.json');
        (new LocalityClient($this->factory, $this->cache, $this->clock))->read($this->account);
        self::assertCount(2, $this->http->recordedRequests());
    }

    public function test_refresh_invalidates_and_refetches(): void
    {
        $this->queueFixture('locality-read.json');
        $client = new LocalityClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        $this->queueFixture('locality-read.json');
        $client->refresh($this->account);

        self::assertCount(2, $this->http->recordedRequests());
    }

    public function test_different_country_and_zipcode_use_different_keys(): void
    {
        $this->queueFixture('locality-read.json');
        $client = new LocalityClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account, 'RO');

        $this->queueFixture('locality-read.json');
        $client->read($this->account, 'RO', 1, 4000, '010011');
        self::assertCount(2, $this->http->recordedRequests());
    }
}
