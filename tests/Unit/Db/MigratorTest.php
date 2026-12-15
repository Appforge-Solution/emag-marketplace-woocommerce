<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Db;

use AppForge\EmagWooCommerce\Db\Migration;
use AppForge\EmagWooCommerce\Db\Migrator;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use wpdb;

final class MigratorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_runs_pending_migrations_in_order_and_records_version(): void
    {
        $applied = [];

        $stored = [];
        Functions\when('get_option')->alias(static function (string $name, mixed $default = false) use (&$stored): mixed {
            return $stored[$name] ?? $default;
        });
        Functions\when('update_option')->alias(static function (string $name, mixed $value) use (&$stored): bool {
            $stored[$name] = $value;
            return true;
        });

        $m1 = $this->migration('2026_04_23_0001_accounts', $applied);
        $m2 = $this->migration('2026_04_23_0002_listings', $applied);

        /** @var wpdb $wpdb */
        $wpdb = $this->createMock(wpdb::class);

        $migrator = new Migrator($wpdb, 'emag_wc_db_version');
        $migrator->register($m2);
        $migrator->register($m1);

        $migrator->run();

        self::assertSame(['2026_04_23_0001_accounts', '2026_04_23_0002_listings'], $applied);
        self::assertSame('2026_04_23_0002_listings', $stored['emag_wc_db_version']);
    }

    public function test_skips_already_applied_migrations(): void
    {
        $applied = [];
        $stored = ['emag_wc_db_version' => '2026_04_23_0001_accounts'];

        Functions\when('get_option')->alias(static function (string $name, mixed $default = false) use (&$stored): mixed {
            return $stored[$name] ?? $default;
        });
        Functions\when('update_option')->alias(static function (string $name, mixed $value) use (&$stored): bool {
            $stored[$name] = $value;
            return true;
        });

        $m1 = $this->migration('2026_04_23_0001_accounts', $applied);
        $m2 = $this->migration('2026_04_23_0002_listings', $applied);

        /** @var wpdb $wpdb */
        $wpdb = $this->createMock(wpdb::class);

        $migrator = new Migrator($wpdb, 'emag_wc_db_version');
        $migrator->register($m1);
        $migrator->register($m2);
        $migrator->run();

        self::assertSame(['2026_04_23_0002_listings'], $applied);
    }

    /**
     * @param list<string> $applied
     */
    private function migration(string $version, array &$applied): Migration
    {
        return new class($version, $applied) implements Migration {
            /**
             * @param list<string> $applied
             */
            public function __construct(
                private readonly string $version,
                private array &$applied
            ) {
            }

            public function version(): string
            {
                return $this->version;
            }

            public function up(\wpdb $wpdb): void
            {
                $this->applied[] = $this->version;
            }

            public function down(\wpdb $wpdb): void
            {
            }
        };
    }
}
