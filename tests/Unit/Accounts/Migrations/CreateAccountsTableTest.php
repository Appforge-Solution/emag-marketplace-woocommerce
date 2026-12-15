<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Accounts\Migrations;

use AppForge\EmagWooCommerce\Accounts\Migrations\CreateAccountsTable;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use wpdb;

final class CreateAccountsTableTest extends TestCase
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
        self::assertSame('2026_04_23_0001_accounts', (new CreateAccountsTable())->version());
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

        (new CreateAccountsTable())->up($wpdb);

        self::assertIsString($captured);
        self::assertStringContainsString('CREATE TABLE wp_emag_accounts', $captured);
        self::assertStringContainsString('UNIQUE KEY uniq_platform_username (platform, username)', $captured);
        self::assertStringContainsString('password_encrypted TEXT NOT NULL', $captured);
        self::assertStringContainsString('DEFAULT CHARACTER SET utf8mb4', $captured);
    }

    public function test_down_drops_table(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->expects(self::once())->method('prepare')->with('DROP TABLE IF EXISTS %i', 'wp_emag_accounts')->willReturn('DROP TABLE IF EXISTS wp_emag_accounts');
        $wpdb->expects(self::once())
            ->method('query')
            ->with(self::stringContains('DROP TABLE IF EXISTS wp_emag_accounts'));

        (new CreateAccountsTable())->down($wpdb);
    }
}
