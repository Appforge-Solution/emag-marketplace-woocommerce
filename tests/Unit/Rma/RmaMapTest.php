<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Rma;

use AppForge\EmagWooCommerce\Rma\RmaMap;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class RmaMapTest extends TestCase
{
    public function test_from_row_hydrates_all_fields(): void
    {
        $map = RmaMap::fromRow([
            'id' => 1,
            'account_id' => 42,
            'emag_rma_id' => 500001,
            'wc_order_id' => 1234,
            'wc_refund_id' => 77,
            'status' => 2,
            'last_synced_at' => '2026-04-23 12:00:00',
            'created_at' => '2026-04-23 11:00:00',
        ]);

        self::assertSame(1, $map->id);
        self::assertSame(500001, $map->emagRmaId);
        self::assertSame(77, $map->wcRefundId);
        self::assertSame(2, $map->status);
        self::assertInstanceOf(DateTimeImmutable::class, $map->lastSyncedAt);
    }
}
