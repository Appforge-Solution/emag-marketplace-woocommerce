<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\RateLimiter;

use AppForge\EmagWooCommerce\Api\RateLimiter\InMemoryTransientStore;
use AppForge\EmagWooCommerce\Api\RateLimiter\RateLimitConfig;
use AppForge\EmagWooCommerce\Api\RateLimiter\RateLimits;
use AppForge\EmagWooCommerce\Api\RateLimiter\TokenBucketRateLimiter;
use AppForge\EmagWooCommerce\Exceptions\RateLimitException;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class RateLimiterTest extends TestCase
{
    private FrozenClock $clock;
    private InMemoryTransientStore $store;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clock = new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00'));
        $this->store = new InMemoryTransientStore();
    }

    public function test_all_non_order_writes_and_labels_share_a_budget(): void
    {
        $limiter = $this->makeLimiter([]);
        $limiter->acquire(1, 'offer_stock', '123');
        $limiter->acquire(1, 'awb', 'read_pdf');
        $limiter->acquire(1, 'product_offer', 'save');
        $limiter->acquire(1, 'order', 'read');
        $this->expectException(RateLimitException::class);
        $limiter->acquire(1, 'offer_stock', '456');
    }

    public function test_acknowledgements_and_nested_orders_share_one_budget(): void
    {
        $limiter = $this->makeLimiter([]);
        foreach (range(1, 12) as $id) {
            $limiter->acquire(1, 'order', 'acknowledge/' . $id);
        }
        $this->expectException(RateLimitException::class);
        $limiter->acquire(1, 'order/volumetry', 'read');
    }

    public function test_calls_within_budget_pass(): void
    {
        $limiter = $this->makeLimiter(['vat/read' => new RateLimits(2, 10, 100)]);

        $limiter->acquire(1, 'vat', 'read');
        $limiter->acquire(1, 'vat', 'read');
        // Advance 1 second to reset the per-second window.
        $this->clock->advance(1);
        $limiter->acquire(1, 'vat', 'read');

        $this->addToAssertionCount(1);
    }

    public function test_per_second_exhaustion_throws_with_retry_after_one(): void
    {
        $limiter = $this->makeLimiter(['vat/read' => new RateLimits(2, 10, 100)]);
        $limiter->acquire(1, 'vat', 'read');
        $limiter->acquire(1, 'vat', 'read');

        try {
            $limiter->acquire(1, 'vat', 'read');
            self::fail('expected RateLimitException');
        } catch (RateLimitException $e) {
            self::assertGreaterThanOrEqual(1, $e->retryAfterSeconds());
            self::assertLessThanOrEqual(1, $e->retryAfterSeconds());
        }
    }

    public function test_window_resets_after_clock_advance(): void
    {
        $limiter = $this->makeLimiter(['vat/read' => new RateLimits(1, 10, 100)]);
        $limiter->acquire(1, 'vat', 'read');

        try {
            $limiter->acquire(1, 'vat', 'read');
            self::fail('expected throttle');
        } catch (RateLimitException $e) {
            // expected.
        }

        $this->clock->advance(1);
        $limiter->acquire(1, 'vat', 'read');
        $this->addToAssertionCount(1);
    }

    public function test_per_minute_exhaustion_throws_with_retry_after_le_60(): void
    {
        $limiter = $this->makeLimiter(['vat/read' => new RateLimits(100, 2, 1000)]);
        $limiter->acquire(1, 'vat', 'read');
        $limiter->acquire(1, 'vat', 'read');

        try {
            $limiter->acquire(1, 'vat', 'read');
            self::fail('expected throttle');
        } catch (RateLimitException $e) {
            self::assertLessThanOrEqual(60, $e->retryAfterSeconds());
            self::assertGreaterThanOrEqual(1, $e->retryAfterSeconds());
        }
    }

    public function test_per_day_exhaustion_throws_with_retry_after_le_86400(): void
    {
        $limiter = $this->makeLimiter(['vat/read' => new RateLimits(100, 100, 1)]);
        $limiter->acquire(1, 'vat', 'read');

        try {
            $limiter->acquire(1, 'vat', 'read');
            self::fail('expected throttle');
        } catch (RateLimitException $e) {
            self::assertLessThanOrEqual(86400, $e->retryAfterSeconds());
            self::assertGreaterThanOrEqual(1, $e->retryAfterSeconds());
        }
    }

    public function test_different_accounts_have_independent_budgets(): void
    {
        $limiter = $this->makeLimiter(['vat/read' => new RateLimits(1, 10, 100)]);
        $limiter->acquire(1, 'vat', 'read');
        $limiter->acquire(2, 'vat', 'read');
        $this->addToAssertionCount(1);
    }

    public function test_explicit_overrides_can_isolate_test_budgets(): void
    {
        $limiter = $this->makeLimiter([
            'vat/read' => new RateLimits(1, 10, 100),
            'handling_time/read' => new RateLimits(1, 10, 100),
        ]);
        $limiter->acquire(1, 'vat', 'read');
        $limiter->acquire(1, 'handling_time', 'read');
        $this->addToAssertionCount(1);
    }

    public function test_throttle_message_includes_resource_action(): void
    {
        $limiter = $this->makeLimiter(['vat/read' => new RateLimits(1, 10, 100)]);
        $limiter->acquire(1, 'vat', 'read');

        try {
            $limiter->acquire(1, 'vat', 'read');
            self::fail('expected throttle');
        } catch (RateLimitException $e) {
            self::assertStringContainsString('vat/read', $e->endpoint());
        }
    }

    /**
     * @param array<string, RateLimits> $custom
     */
    private function makeLimiter(array $custom): TokenBucketRateLimiter
    {
        return new TokenBucketRateLimiter($this->store, new RateLimitConfig($custom), $this->clock);
    }
}
