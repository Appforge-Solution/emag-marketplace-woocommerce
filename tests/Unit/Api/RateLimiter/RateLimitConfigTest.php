<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\RateLimiter;

use AppForge\EmagWooCommerce\Api\RateLimiter\RateLimitConfig;
use AppForge\EmagWooCommerce\Api\RateLimiter\RateLimits;
use PHPUnit\Framework\TestCase;

final class RateLimitConfigTest extends TestCase
{
    public function test_rate_limits_exposes_window_values(): void
    {
        $limits = new RateLimits(3, 60, 720);
        self::assertSame(3, $limits->perSecond);
        self::assertSame(60, $limits->perMinute);
        self::assertSame(720, $limits->perDay);
    }

    public function test_unknown_resource_falls_back_to_defaults(): void
    {
        $config = new RateLimitConfig();
        $limits = $config->limitsFor('unknown', 'whatever');

        self::assertSame(3, $limits->perSecond);
        self::assertSame(180, $limits->perMinute);
        self::assertSame(0, $limits->perDay);
    }

    public function test_known_resource_action_returns_documented_limits(): void
    {
        $config = new RateLimitConfig();

        $order_read = $config->limitsFor('order', 'read');
        self::assertSame(12, $order_read->perSecond);
        self::assertSame(720, $order_read->perMinute);
        self::assertSame(0, $order_read->perDay);

        $category_read = $config->limitsFor('category', 'read');
        self::assertSame(3, $category_read->perSecond);
        self::assertSame(180, $category_read->perMinute);
        self::assertSame(0, $category_read->perDay);

        $vat_read = $config->limitsFor('vat', 'read');
        self::assertSame(3, $vat_read->perSecond);
        self::assertSame(180, $vat_read->perMinute);
        self::assertSame(0, $vat_read->perDay);
    }

    public function test_custom_limits_can_be_passed_in(): void
    {
        $custom = [
            'order/read' => new RateLimits(10, 100, 1000),
        ];
        $config = new RateLimitConfig($custom);
        $limits = $config->limitsFor('order', 'read');
        self::assertSame(10, $limits->perSecond);
    }
}
