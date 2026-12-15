<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog\Jobs;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Catalog\Jobs\ReadValidationJob;
use AppForge\EmagWooCommerce\Catalog\ValidationStatusReader;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Support\NullLogger;
use PHPUnit\Framework\TestCase;

final class ReadValidationJobTest extends TestCase
{
    private function account(): Account
    {
        return new Account(42, 'A', Platform::RO, 'u', 'p', true, 1, 1, null, 'UTC', null, null);
    }

    public function test_run_skips_when_account_not_found(): void
    {
        $reader = $this->createMock(ValidationStatusReader::class);
        $reader->expects(self::never())->method('refresh');
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn(null);

        $job = new ReadValidationJob($reader, $accounts, new NullLogger());
        $job->run(42);
    }

    public function test_run_pages_until_zero_processed(): void
    {
        $reader = $this->createMock(ValidationStatusReader::class);
        $reader->expects(self::exactly(3))
            ->method('refresh')
            ->willReturnOnConsecutiveCalls(100, 50, 0);
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn($this->account());

        $job = new ReadValidationJob($reader, $accounts, new NullLogger());
        $job->run(42);
    }

}
