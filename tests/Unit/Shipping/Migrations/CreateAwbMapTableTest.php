<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Shipping\Migrations;

use AppForge\EmagWooCommerce\Shipping\Migrations\CreateAwbMapTable;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use wpdb;

final class CreateAwbMapTableTest extends TestCase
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
        self::assertSame('2026_04_23_0006_awb_map', (new CreateAwbMapTable())->version());
    }

    public function test_up_invokes_dbdelta(): void
    {
        $captured = null;
        Functions\when('dbDelta')->alias(static function (string $sql) use (&$captured): array {
            $captured = $sql;
            return [];
        });

        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->method('get_charset_collate')->willReturn('');

        (new CreateAwbMapTable())->up($wpdb);

        self::assertIsString($captured);
        self::assertStringContainsString('CREATE TABLE wp_emag_awb_map', $captured);
        self::assertStringContainsString('UNIQUE KEY uniq_account_awb', $captured);
        self::assertStringContainsString('KEY idx_wc_order', $captured);
        self::assertStringContainsString('pdf_cached_at DATETIME NULL', $captured);
    }

    public function test_down_drops_table(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->expects(self::once())->method('prepare')->with('DROP TABLE IF EXISTS %i', 'wp_emag_awb_map')->willReturn('DROP TABLE IF EXISTS wp_emag_awb_map');
        $wpdb->expects(self::once())
            ->method('query')
            ->with(self::stringContains('DROP TABLE IF EXISTS wp_emag_awb_map'));

        (new CreateAwbMapTable())->down($wpdb);
    }
}
