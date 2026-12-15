<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Dto\CourierAccount;
use AppForge\EmagWooCommerce\Api\Resource\CourierAccountsClient;

final class CourierAccountsClientTest extends ResourceClientTestCase
{
    public function test_cache_miss_fetches_and_caches(): void
    {
        $this->queueFixture('courier-accounts-read.json');
        $client = new CourierAccountsClient($this->factory, $this->cache, $this->clock);

        $result = $client->read($this->account);
        self::assertCount(2, $result);
        self::assertContainsOnlyInstancesOf(CourierAccount::class, $result);
    }

    public function test_cache_hit_skips_http_call(): void
    {
        $this->queueFixture('courier-accounts-read.json');
        $client = new CourierAccountsClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);
        $client->read($this->account);
        self::assertCount(1, $this->http->recordedRequests());
    }

    public function test_expired_cache_refetches(): void
    {
        $this->queueFixture('courier-accounts-read.json');
        $client = new CourierAccountsClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        $this->advance(86_401);
        $this->queueFixture('courier-accounts-read.json');
        (new CourierAccountsClient($this->factory, $this->cache, $this->clock))->read($this->account);
        self::assertCount(2, $this->http->recordedRequests());
    }

    public function test_refresh_invalidates_and_refetches(): void
    {
        $this->queueFixture('courier-accounts-read.json');
        $client = new CourierAccountsClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        $this->queueFixture('courier-accounts-read.json');
        $client->refresh($this->account);
        self::assertCount(2, $this->http->recordedRequests());
    }
}
