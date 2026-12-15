<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Shipping;

use AppForge\EmagWooCommerce\Shipping\AwbMap;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class AwbMapTest extends TestCase
{
    public function test_from_row_hydrates_all_fields(): void
    {
        $map = AwbMap::fromRow([
            'id' => 1,
            'account_id' => 42,
            'emag_awb_id' => 900001,
            'wc_order_id' => 1234,
            'courier_account_id' => 5,
            'status' => 'Pending',
            'tracking_url' => 'https://tracking.example.com/900001',
            'pdf_cached_at' => '2026-04-23 12:00:00',
            'created_at' => '2026-04-23 11:00:00',
            'updated_at' => '2026-04-23 12:00:00',
        ]);

        self::assertSame(1, $map->id);
        self::assertSame(900001, $map->emagAwbId);
        self::assertSame('Pending', $map->status);
        self::assertInstanceOf(DateTimeImmutable::class, $map->pdfCachedAt);
    }

    public function test_from_row_handles_nulls(): void
    {
        $map = AwbMap::fromRow([
            'id' => 1,
            'account_id' => 42,
            'emag_awb_id' => 900001,
            'wc_order_id' => 1234,
            'courier_account_id' => 5,
            'status' => 'Pending',
            'tracking_url' => null,
            'pdf_cached_at' => null,
            'created_at' => '2026-04-23 11:00:00',
            'updated_at' => '2026-04-23 11:00:00',
        ]);

        self::assertNull($map->trackingUrl);
        self::assertNull($map->pdfCachedAt);
    }
}
