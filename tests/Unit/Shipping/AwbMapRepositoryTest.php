<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Shipping;

use AppForge\EmagWooCommerce\Shipping\AwbMap;
use AppForge\EmagWooCommerce\Shipping\AwbMapRepository;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use wpdb;

final class AwbMapRepositoryTest extends TestCase
{
    public function test_create_inserts_and_returns_insert_id(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->insert_id = 42;
        $wpdb->expects(self::once())->method('insert')
            ->with(
                self::equalTo('wp_emag_awb_map'),
                self::callback(static function (array $data): bool {
                    return 5 === $data['account_id']
                        && 900001 === $data['emag_awb_id']
                        && 1234 === $data['wc_order_id']
                        && 7 === $data['courier_account_id']
                        && 'Pending' === $data['status'];
                })
            );

        $repo = new AwbMapRepository($wpdb);
        $id = $repo->create(new AwbMap(null, 5, 900001, 1234, 7, 'Pending', null, null, null, null));

        self::assertSame(42, $id);
    }

    public function test_update_status_updates_row(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->expects(self::once())->method('update')
            ->with(
                self::equalTo('wp_emag_awb_map'),
                self::callback(static fn(array $data): bool => 'InTransit' === $data['status']),
                self::equalTo(['id' => 77])
            );

        $repo = new AwbMapRepository($wpdb);
        $repo->updateStatus(77, 'InTransit');
    }

    public function test_mark_pdf_cached_updates_row(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->expects(self::once())->method('update')
            ->with(
                self::equalTo('wp_emag_awb_map'),
                self::callback(static fn(array $data): bool => '2026-04-23 12:00:00' === $data['pdf_cached_at']),
                self::equalTo(['id' => 99])
            );

        $repo = new AwbMapRepository($wpdb);
        $repo->markPdfCached(99, new DateTimeImmutable('2026-04-23 12:00:00'));
    }
}
