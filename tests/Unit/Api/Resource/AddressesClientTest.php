<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Dto\Address;
use AppForge\EmagWooCommerce\Api\Resource\AddressesClient;

final class AddressesClientTest extends ResourceClientTestCase
{
    public function test_cache_miss_fetches_and_caches(): void
    {
        $this->queueFixture('addresses-read.json');
        $client = new AddressesClient($this->factory, $this->cache, $this->clock);

        $result = $client->read($this->account);
        self::assertCount(2, $result);
        self::assertContainsOnlyInstancesOf(Address::class, $result);
    }

    public function test_cache_hit_skips_http_call(): void
    {
        $this->queueFixture('addresses-read.json');
        $client = new AddressesClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);
        $client->read($this->account);
        self::assertCount(1, $this->http->recordedRequests());
    }

    public function test_expired_cache_refetches(): void
    {
        $this->queueFixture('addresses-read.json');
        $client = new AddressesClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        $this->advance(86_401);
        $this->queueFixture('addresses-read.json');
        (new AddressesClient($this->factory, $this->cache, $this->clock))->read($this->account);
        self::assertCount(2, $this->http->recordedRequests());
    }

    public function test_refresh_invalidates_and_refetches(): void
    {
        $this->queueFixture('addresses-read.json');
        $client = new AddressesClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        $this->queueFixture('addresses-read.json');
        $client->refresh($this->account);
        self::assertCount(2, $this->http->recordedRequests());
    }
}
