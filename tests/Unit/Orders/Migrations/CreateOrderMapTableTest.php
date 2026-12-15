<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders\Migrations;

use AppForge\EmagWooCommerce\Orders\Migrations\CreateOrderMapTable;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use wpdb;

final class CreateOrderMapTableTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        if (!defined('ABSPATH')) {
            define('ABSPATH', '/tmp/fake-abspath/');
        }
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_version_is_stable(): void
    {
        self::assertSame('2026_04_23_0005_order_map', (new CreateOrderMapTable())->version());
    }

    public function test_up_invokes_dbdelta_with_create_table_sql(): void
    {
        $captured = null;
        Functions\when('dbDelta')->alias(static function (string $sql) use (&$captured): array {
            $captured = $sql;
            return [];
        });

        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->method('get_charset_collate')->willReturn('DEFAULT CHARACTER SET utf8mb4');

        (new CreateOrderMapTable())->up($wpdb);

        self::assertIsString($captured);
        self::assertStringContainsString('CREATE TABLE wp_emag_order_map', $captured);
        self::assertStringContainsString('UNIQUE KEY uniq_account_emag_order', $captured);
        self::assertStringContainsString('KEY idx_wc_order', $captured);
        self::assertStringContainsString('emag_status TINYINT UNSIGNED', $captured);
    }

    public function test_down_drops_table(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->expects(self::once())->method('prepare')->with('DROP TABLE IF EXISTS %i', 'wp_emag_order_map')->willReturn('DROP TABLE IF EXISTS wp_emag_order_map');
        $wpdb->expects(self::once())
            ->method('query')
            ->with(self::stringContains('DROP TABLE IF EXISTS wp_emag_order_map'));

        (new CreateOrderMapTable())->down($wpdb);
    }
}
