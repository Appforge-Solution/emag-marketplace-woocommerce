<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Rma\Jobs;

use AppForge\EmagWooCommerce\Rma\Jobs\RmaSyncJob;
use AppForge\EmagWooCommerce\Rma\RmaImporter;
use AppForge\EmagWooCommerce\Support\NullLogger;
use PHPUnit\Framework\TestCase;

final class RmaSyncJobTest extends TestCase
{
    public function test_run_delegates_to_importer(): void
    {
        $importer = new class extends RmaImporter {
            public int $called = 0;
            public int $with = 0;
            public function __construct()
            {
            }
            public function run(int $account_id): int
            {
                $this->called++;
                $this->with = $account_id;
                return 0;
            }
        };

        $job = new RmaSyncJob($importer, new NullLogger());
        $job->run(42);

        self::assertSame(1, $importer->called);
        self::assertSame(42, $importer->with);
    }

    public function test_run_swallows_exceptions(): void
    {
        $importer = new class extends RmaImporter {
            public function __construct()
            {
            }
            public function run(int $account_id): int
            {
                throw new \RuntimeException('boom');
            }
        };

        $job = new RmaSyncJob($importer, new NullLogger());
        $job->run(42);

        self::assertTrue(true);
    }
}
