<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Shipping;

use AppForge\EmagWooCommerce\Shipping\Package;
use AppForge\EmagWooCommerce\Shipping\PackageService;
use PHPUnit\Framework\TestCase;
use WC_Order;

final class PackageServiceTest extends TestCase
{
    public function test_build_for_empty_order_returns_parcel_with_zero_weight(): void
    {
        $order = $this->createMock(WC_Order::class);
        $order->method('get_items')->willReturn([]);

        $pkg = (new PackageService())->buildForOrder($order);

        self::assertSame(Package::TYPE_PARCEL, $pkg->type);
        self::assertSame(0.0, $pkg->weight);
    }
}
