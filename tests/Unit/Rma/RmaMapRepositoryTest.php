<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Rma;

use AppForge\EmagWooCommerce\Rma\RmaMap;
use AppForge\EmagWooCommerce\Rma\RmaMapRepository;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use wpdb;

final class RmaMapRepositoryTest extends TestCase
{
    public function test_create_inserts_row(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->insert_id = 42;
        $wpdb->expects(self::once())->method('insert');

        $repo = new RmaMapRepository($wpdb);
        $id = $repo->create(new RmaMap(null, 5, 500001, 1234, null, 1, new DateTimeImmutable('2026-04-23 12:00:00'), null));

        self::assertSame(42, $id);
    }

    public function test_link_refund_updates_row(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->expects(self::once())->method('update')
            ->with(
                self::equalTo('wp_emag_rma_map'),
                self::equalTo(['wc_refund_id' => 99]),
                self::equalTo(['id' => 1])
            );

        $repo = new RmaMapRepository($wpdb);
        $repo->linkRefund(1, 99);
    }
}
