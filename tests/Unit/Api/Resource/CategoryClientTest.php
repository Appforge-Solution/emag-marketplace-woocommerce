<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Dto\Category;
use AppForge\EmagWooCommerce\Api\Resource\CategoryClient;

final class CategoryClientTest extends ResourceClientTestCase
{
    public function test_cache_miss_fetches_and_caches(): void
    {
        $this->queueFixture('category-read.json');
        $client = new CategoryClient($this->factory, $this->cache, $this->clock);

        $result = $client->read($this->account);

        self::assertCount(2, $result);
        self::assertContainsOnlyInstancesOf(Category::class, $result);
        self::assertSame(506, $result[0]->id);
        self::assertCount(1, $this->http->recordedRequests());
    }

    public function test_cache_hit_skips_http_call(): void
    {
        $this->queueFixture('category-read.json');
        $client = new CategoryClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        $result = $client->read($this->account);
        self::assertCount(2, $result);
        self::assertCount(1, $this->http->recordedRequests());
    }

    public function test_expired_cache_refetches(): void
    {
        $this->queueFixture('category-read.json');
        $client = new CategoryClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        $this->advance(86_401);
        $this->queueFixture('category-read.json');

        $client = new CategoryClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        self::assertCount(2, $this->http->recordedRequests());
    }

    public function test_refresh_invalidates_and_refetches(): void
    {
        $this->queueFixture('category-read.json');
        $client = new CategoryClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        $this->queueFixture('category-read.json');
        $client->refresh($this->account);

        self::assertCount(2, $this->http->recordedRequests());
    }

    public function test_detail_and_tree_use_different_cache_keys(): void
    {
        $this->queueFixture('category-read.json');
        $client = new CategoryClient($this->factory, $this->cache, $this->clock);
        $client->read($this->account);

        // Detail-by-id should be a separate cache key -> new HTTP.
        $this->queueFixture('category-read.json');
        $client->read($this->account, 506);

        self::assertCount(2, $this->http->recordedRequests());
    }
}
