<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Rma\Migrations;

use AppForge\EmagWooCommerce\Rma\Migrations\CreateRmaMapTable;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use wpdb;

final class CreateRmaMapTableTest extends TestCase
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
        self::assertSame('2026_04_23_0007_rma_map', (new CreateRmaMapTable())->version());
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

        (new CreateRmaMapTable())->up($wpdb);

        self::assertIsString($captured);
        self::assertStringContainsString('CREATE TABLE wp_emag_rma_map', $captured);
        self::assertStringContainsString('UNIQUE KEY uniq_account_rma', $captured);
    }
}
