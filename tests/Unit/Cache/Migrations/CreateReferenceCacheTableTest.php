<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Cache\Migrations;

use AppForge\EmagWooCommerce\Cache\Migrations\CreateReferenceCacheTable;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use wpdb;

final class CreateReferenceCacheTableTest extends TestCase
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
        self::assertSame('2026_04_23_0002_reference_cache', (new CreateReferenceCacheTable())->version());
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
        $wpdb->method('get_charset_collate')->willReturn('DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

        (new CreateReferenceCacheTable())->up($wpdb);

        self::assertIsString($captured);
        self::assertStringContainsString('CREATE TABLE wp_emag_reference_cache', $captured);
        self::assertStringContainsString('account_id BIGINT UNSIGNED NULL', $captured);
        self::assertStringContainsString('type VARCHAR(64) NOT NULL', $captured);
        self::assertStringContainsString('cache_key VARCHAR(190) NOT NULL', $captured);
        self::assertStringContainsString('payload LONGTEXT NOT NULL', $captured);
        self::assertStringContainsString('fetched_at DATETIME NOT NULL', $captured);
        self::assertStringContainsString('expires_at DATETIME NOT NULL', $captured);
        self::assertStringContainsString('UNIQUE KEY uniq_account_type_key (account_id, type, cache_key)', $captured);
        self::assertStringContainsString('DEFAULT CHARACTER SET utf8mb4', $captured);
    }

    public function test_down_drops_table(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->expects(self::once())->method('prepare')->with('DROP TABLE IF EXISTS %i', 'wp_emag_reference_cache')->willReturn('DROP TABLE IF EXISTS wp_emag_reference_cache');
        $wpdb->expects(self::once())
            ->method('query')
            ->with(self::stringContains('DROP TABLE IF EXISTS wp_emag_reference_cache'));

        (new CreateReferenceCacheTable())->down($wpdb);
    }
}
