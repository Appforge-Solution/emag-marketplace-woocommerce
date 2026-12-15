<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog\Jobs;

use AppForge\EmagWooCommerce\Catalog\Jobs\PublishListingJob;
use AppForge\EmagWooCommerce\Catalog\Publisher;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Support\NullLogger;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PublishListingJobTest extends TestCase
{
    public function test_run_delegates_to_publisher(): void
    {
        $publisher = $this->createMock(Publisher::class);
        $publisher->expects(self::once())->method('publish')->with(7);

        $job = new PublishListingJob($publisher, new NullLogger());
        $job->run(7);
    }

    public function test_run_swallows_api_exception(): void
    {
        $publisher = $this->createMock(Publisher::class);
        $publisher->method('publish')->willThrowException(new ApiException('boom', 500));

        $job = new PublishListingJob($publisher, new NullLogger());
        $job->run(7);
        self::assertTrue(true);
    }

    public function test_run_swallows_unexpected_throwable(): void
    {
        $publisher = $this->createMock(Publisher::class);
        $publisher->method('publish')->willThrowException(new RuntimeException('bad'));

        $job = new PublishListingJob($publisher, new NullLogger());
        $job->run(7);
        self::assertTrue(true);
    }
}
