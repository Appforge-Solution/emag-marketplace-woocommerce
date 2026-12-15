<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Orders\OrderMap;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class OrderMapRepositoryTest extends TestCase
{
    public function test_create_inserts_row_and_returns_id(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->insert_id = 7;
        $repo = new OrderMapRepository($wpdb);

        $map = new OrderMap(null, 42, 1001, 5001, 1, null, null);
        $id = $repo->create($map);

        self::assertSame(7, $id);
        self::assertCount(1, $wpdb->insertCalls);
        $data = $wpdb->insertCalls[0]['data'];
        self::assertSame(42, $data['account_id']);
        self::assertSame(1001, $data['emag_order_id']);
        self::assertSame(5001, $data['wc_order_id']);
        self::assertSame(1, $data['emag_status']);
        self::assertArrayHasKey('last_synced_at', $data);
        self::assertArrayHasKey('created_at', $data);
    }

    public function test_find_by_emag_order_id_hydrates_or_returns_null(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->nextRow = [
            'id' => 1,
            'account_id' => 42,
            'emag_order_id' => 1001,
            'wc_order_id' => 5001,
            'emag_status' => 2,
            'last_synced_at' => '2026-04-23 12:00:00',
            'created_at' => '2026-04-23 11:00:00',
        ];
        $repo = new OrderMapRepository($wpdb);

        $map = $repo->findByEmagOrderId(42, 1001);

        self::assertNotNull($map);
        self::assertSame(5001, $map->wcOrderId);

        $wpdb->nextRow = null;
        self::assertNull($repo->findByEmagOrderId(42, 9999));
    }

    public function test_find_by_wc_order_id_hydrates_or_returns_null(): void
    {
        $wpdb = new RecordingWpdb();
        $wpdb->nextRow = [
            'id' => 2,
            'account_id' => 42,
            'emag_order_id' => 1002,
            'wc_order_id' => 5002,
            'emag_status' => 4,
            'last_synced_at' => '2026-04-23 12:00:00',
            'created_at' => '2026-04-23 11:00:00',
        ];
        $repo = new OrderMapRepository($wpdb);

        $map = $repo->findByWcOrderId(5002);

        self::assertNotNull($map);
        self::assertSame(1002, $map->emagOrderId);
    }

    public function test_update_status_updates_row(): void
    {
        $wpdb = new RecordingWpdb();
        $repo = new OrderMapRepository($wpdb);

        $repo->updateStatus(10, 3, new DateTimeImmutable('2026-04-23 14:00:00'));

        self::assertCount(1, $wpdb->updateCalls);
        $call = $wpdb->updateCalls[0];
        self::assertSame(['id' => 10], $call['where']);
        self::assertSame(3, $call['data']['emag_status']);
        self::assertSame('2026-04-23 14:00:00', $call['data']['last_synced_at']);
    }
}
