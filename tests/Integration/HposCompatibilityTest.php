<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Integration;

use Automattic\WooCommerce\Utilities\OrderUtil;
use PHPUnit\Framework\TestCase;

final class HposCompatibilityTest extends TestCase
{
    public function test_plugin_is_loaded(): void
    {
        self::assertTrue(class_exists(\AppForge\EmagWooCommerce\Plugin::class));
        self::assertTrue(\AppForge\EmagWooCommerce\Plugin::instance()->isBooted());
    }

    public function test_hpos_is_enabled(): void
    {
        if (!class_exists(OrderUtil::class)) {
            self::markTestSkipped('WooCommerce not available.');
        }
        self::assertTrue(OrderUtil::custom_orders_table_usage_is_enabled());
    }
}
