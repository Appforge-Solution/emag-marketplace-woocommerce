<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Orders\OrderMap;
use PHPUnit\Framework\TestCase;

final class OrderMapTest extends TestCase
{
    public function test_from_row_hydrates_columns(): void
    {
        $map = OrderMap::fromRow([
            'id' => 1,
            'account_id' => 42,
            'emag_order_id' => 1001,
            'wc_order_id' => 5001,
            'emag_status' => 2,
            'last_synced_at' => '2026-04-23 12:00:00',
            'created_at' => '2026-04-23 11:00:00',
        ]);

        self::assertSame(1, $map->id);
        self::assertSame(42, $map->accountId);
        self::assertSame(1001, $map->emagOrderId);
        self::assertSame(5001, $map->wcOrderId);
        self::assertSame(2, $map->emagStatus);
        self::assertNotNull($map->lastSyncedAt);
        self::assertSame('2026-04-23 12:00:00', $map->lastSyncedAt->format('Y-m-d H:i:s'));
    }

    public function test_from_row_allows_missing_id(): void
    {
        $map = OrderMap::fromRow([
            'account_id' => 42,
            'emag_order_id' => 1001,
            'wc_order_id' => 5001,
            'emag_status' => 1,
        ]);

        self::assertNull($map->id);
        self::assertNull($map->lastSyncedAt);
    }
}
