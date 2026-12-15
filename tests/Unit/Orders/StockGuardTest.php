<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Orders\StockGuard;
use PHPUnit\Framework\TestCase;

final class StockGuardTest extends TestCase
{
    public function test_returns_false_for_emag_orders(): void
    {
        $order = new WcOrderStub();
        $order->meta['_emag_account_id'] = '42';

        $guard = new StockGuard();
        self::assertFalse($guard->shouldReduceStock(true, $order));
    }

    public function test_passes_through_when_not_emag_order(): void
    {
        $order = new WcOrderStub();

        $guard = new StockGuard();
        self::assertTrue($guard->shouldReduceStock(true, $order));
        self::assertFalse($guard->shouldReduceStock(false, $order));
    }
}
