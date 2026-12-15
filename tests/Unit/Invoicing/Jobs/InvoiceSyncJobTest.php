<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Invoicing\Jobs;

use AppForge\EmagWooCommerce\Invoicing\CustomerInvoiceImporter;
use AppForge\EmagWooCommerce\Invoicing\InvoiceImporter;
use AppForge\EmagWooCommerce\Invoicing\Jobs\InvoiceSyncJob;
use AppForge\EmagWooCommerce\Support\NullLogger;
use PHPUnit\Framework\TestCase;

final class InvoiceSyncJobTest extends TestCase
{
    public function test_run_invokes_both_importers(): void
    {
        $invoices = new class extends InvoiceImporter {
            public int $calls = 0;
            public function __construct()
            {
            }
            public function run(int $account_id): int
            {
                $this->calls++;
                return 0;
            }
        };
        $customers = new class extends CustomerInvoiceImporter {
            public int $calls = 0;
            public function __construct()
            {
            }
            public function run(int $account_id): int
            {
                $this->calls++;
                return 0;
            }
        };

        $job = new InvoiceSyncJob($invoices, $customers, new NullLogger());
        $job->run(1);

        self::assertSame(1, $invoices->calls);
        self::assertSame(1, $customers->calls);
    }

    public function test_run_swallows_invoice_failure_and_still_calls_customer(): void
    {
        $invoices = new class extends InvoiceImporter {
            public function __construct()
            {
            }
            public function run(int $account_id): int
            {
                throw new \RuntimeException('boom');
            }
        };
        $customers = new class extends CustomerInvoiceImporter {
            public int $calls = 0;
            public function __construct()
            {
            }
            public function run(int $account_id): int
            {
                $this->calls++;
                return 0;
            }
        };
        $job = new InvoiceSyncJob($invoices, $customers, new NullLogger());
        $job->run(1);
        self::assertSame(1, $customers->calls);
    }
}
