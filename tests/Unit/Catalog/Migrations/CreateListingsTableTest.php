<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog\Migrations;

use AppForge\EmagWooCommerce\Catalog\Migrations\CreateListingsTable;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use wpdb;

final class CreateListingsTableTest extends TestCase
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
        self::assertSame('2026_04_23_0003_listings', (new CreateListingsTable())->version());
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

        (new CreateListingsTable())->up($wpdb);

        self::assertIsString($captured);
        self::assertStringContainsString('CREATE TABLE wp_emag_listings', $captured);
        self::assertStringContainsString('UNIQUE KEY uniq_account_product_variation', $captured);
        self::assertStringContainsString('KEY idx_account_sync', $captured);
        self::assertStringContainsString('KEY idx_emag_product', $captured);
        self::assertStringContainsString('last_sent_payload_hash VARCHAR(64)', $captured);
    }

    public function test_down_drops_table(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->expects(self::once())->method('prepare')->with('DROP TABLE IF EXISTS %i', 'wp_emag_listings')->willReturn('DROP TABLE IF EXISTS wp_emag_listings');
        $wpdb->expects(self::once())
            ->method('query')
            ->with(self::stringContains('DROP TABLE IF EXISTS wp_emag_listings'));

        (new CreateListingsTable())->down($wpdb);
    }
}
