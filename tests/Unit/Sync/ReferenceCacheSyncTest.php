<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Sync;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\AddressesClient;
use AppForge\EmagWooCommerce\Api\Resource\CategoryClient;
use AppForge\EmagWooCommerce\Api\Resource\CourierAccountsClient;
use AppForge\EmagWooCommerce\Api\Resource\HandlingTimeClient;
use AppForge\EmagWooCommerce\Api\Resource\LocalityClient;
use AppForge\EmagWooCommerce\Api\Resource\VatClient;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use AppForge\EmagWooCommerce\Sync\ReferenceCacheSync;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ReferenceCacheSyncTest extends TestCase
{
    public function test_run_refreshes_every_resource_for_an_account(): void
    {
        $account = $this->makeAccount(42);
        $repo = new FakeRepo($account);

        [$category, $vat, $handling, $locality, $couriers, $addresses] = $this->makeAllClientMocks();
        $category->expects(self::once())->method('refresh')->with($account);
        $vat->expects(self::once())->method('refresh')->with($account);
        $handling->expects(self::once())->method('refresh')->with($account);
        $locality->expects(self::once())->method('refresh')->with($account);
        $couriers->expects(self::once())->method('refresh')->with($account);
        $addresses->expects(self::once())->method('refresh')->with($account);

        $sync = new ReferenceCacheSync(
            $category,
            $vat,
            $handling,
            $locality,
            $couriers,
            $addresses,
            $repo,
            new NullLogger()
        );
        $sync->run(42);
    }

    public function test_exception_in_one_client_does_not_block_the_others(): void
    {
        $account = $this->makeAccount(7);
        $repo = new FakeRepo($account);

        [$category, $vat, $handling, $locality, $couriers, $addresses] = $this->makeAllClientMocks();
        $category->expects(self::once())->method('refresh');
        $vat->expects(self::once())->method('refresh')->willThrowException(new RuntimeException('boom'));
        $handling->expects(self::once())->method('refresh');
        $locality->expects(self::once())->method('refresh');
        $couriers->expects(self::once())->method('refresh');
        $addresses->expects(self::once())->method('refresh');

        $logger = new RecordingLogger();

        $sync = new ReferenceCacheSync(
            $category,
            $vat,
            $handling,
            $locality,
            $couriers,
            $addresses,
            $repo,
            $logger
        );
        $sync->run(7);

        self::assertNotSame([], $logger->warnings);
    }

    public function test_missing_account_logs_and_returns(): void
    {
        $repo = new FakeRepo(null);
        [$category, $vat, $handling, $locality, $couriers, $addresses] = $this->makeAllClientMocks();
        $category->expects(self::never())->method('refresh');
        $vat->expects(self::never())->method('refresh');
        $handling->expects(self::never())->method('refresh');
        $locality->expects(self::never())->method('refresh');
        $couriers->expects(self::never())->method('refresh');
        $addresses->expects(self::never())->method('refresh');

        $logger = new RecordingLogger();

        $sync = new ReferenceCacheSync(
            $category,
            $vat,
            $handling,
            $locality,
            $couriers,
            $addresses,
            $repo,
            $logger
        );
        $sync->run(123);

        self::assertNotSame([], $logger->warnings);
    }

    /**
     * @return array{0: CategoryClient&MockObject, 1: VatClient&MockObject, 2: HandlingTimeClient&MockObject, 3: LocalityClient&MockObject, 4: CourierAccountsClient&MockObject, 5: AddressesClient&MockObject}
     */
    private function makeAllClientMocks(): array
    {
        return [
            $this->createMock(CategoryClient::class),
            $this->createMock(VatClient::class),
            $this->createMock(HandlingTimeClient::class),
            $this->createMock(LocalityClient::class),
            $this->createMock(CourierAccountsClient::class),
            $this->createMock(AddressesClient::class),
        ];
    }

    private function makeAccount(int $id): Account
    {
        return new Account(
            id: $id,
            name: 'acc-' . $id,
            platform: Platform::RO,
            username: 'u',
            password: 'p',
            isActive: true,
            defaultVatId: 1,
            defaultHandlingTime: 1,
            sourceLanguage: null,
            timezone: 'UTC',
            createdAt: null,
            updatedAt: null,
        );
    }
}

/**
 * @internal
 */
final class FakeRepo extends AccountRepository
{
    public function __construct(private readonly ?Account $account)
    {
    }

    public function find(int $id): ?Account
    {
        return $this->account;
    }
}

/**
 * @internal
 */
final class RecordingLogger implements LoggerInterface
{
    /** @var list<array<string, mixed>> */
    public array $warnings = [];

    public function debug(string $message, array $context = []): void
    {
    }

    public function info(string $message, array $context = []): void
    {
    }

    public function warning(string $message, array $context = []): void
    {
        $this->warnings[] = ['message' => $message, 'context' => $context];
    }

    public function error(string $message, array $context = []): void
    {
    }

    public function critical(string $message, array $context = []): void
    {
    }
}
