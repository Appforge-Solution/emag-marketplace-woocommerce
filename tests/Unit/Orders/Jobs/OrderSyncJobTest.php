<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders\Jobs;

use AppForge\EmagWooCommerce\Orders\Jobs\OrderSyncJob;
use AppForge\EmagWooCommerce\Orders\OrderImporter;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class OrderSyncJobTest extends TestCase
{
    public function test_run_delegates_to_importer(): void
    {
        $importer = new class extends OrderImporter {
            public int $calls = 0;
            public int $lastAccountId = 0;
            public function __construct()
            {
            }
            public function run(int $account_id, array $filters = [], int $max_pages = 10): int
            {
                $this->calls++;
                $this->lastAccountId = $account_id;
                return 0;
            }
        };

        (new OrderSyncJob($importer, new NullLogger()))->run(42);

        self::assertSame(1, $importer->calls);
        self::assertSame(42, $importer->lastAccountId);
    }

    public function test_run_logs_error_and_swallows_exception(): void
    {
        $importer = new class extends OrderImporter {
            public function __construct()
            {
            }
            public function run(int $account_id, array $filters = [], int $max_pages = 10): int
            {
                throw new RuntimeException('boom');
            }
        };

        $logger = new class implements LoggerInterface {
            public int $errors = 0;
            public function debug(string $m, array $c = []): void {}
            public function info(string $m, array $c = []): void {}
            public function warning(string $m, array $c = []): void {}
            public function error(string $m, array $c = []): void { $this->errors++; }
            public function critical(string $m, array $c = []): void {}
        };

        (new OrderSyncJob($importer, $logger))->run(42);

        self::assertSame(1, $logger->errors);
    }
}
