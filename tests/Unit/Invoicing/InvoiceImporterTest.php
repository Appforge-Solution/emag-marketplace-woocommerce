<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Invoicing;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\InvoiceClient;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Invoicing\InvoiceImporter;
use AppForge\EmagWooCommerce\Invoicing\InvoiceMap;
use AppForge\EmagWooCommerce\Invoicing\InvoiceMapRepository;
use AppForge\EmagWooCommerce\Orders\OrderMap;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class InvoiceImporterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        $options = [
        ];
        Functions\when('get_option')->alias(static fn(string $n, mixed $d = false) => $options[$n] ?? $d);
        Functions\when('update_option')->justReturn(true);
        Functions\when('home_url')->justReturn('https://test');
        Functions\when('wp_generate_uuid4')->justReturn('uuid');
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function account(): Account
    {
        return new Account(42, 'n', Platform::RO, 'u', 'p', true, 1, 1, null, 'UTC', null, null);
    }

    public function test_run_creates_invoice_maps_for_new_rows(): void
    {
        $client = new class extends InvoiceClient {
            public function __construct()
            {
            }
            public function read(Account $a, array $f = [], int $p = 1, int $pp = 100): array
            {
                return 1 === $p ? [['number' => 'FC-101', 'order_id' => 7001, 'emitted_at' => '2026-04-01 12:00:00']] : [];
            }
        };

        $created = [];
        $maps = new class($created) extends InvoiceMapRepository {
            /** @var array<int, InvoiceMap> */
            public array $createdRows;
            public function __construct(array &$created)
            {
                $this->createdRows = &$created;
            }
            public function findOne(int $a, string $id, string $t): ?InvoiceMap
            {
                return null;
            }
            public function create(InvoiceMap $m): int
            {
                $this->createdRows[] = $m;
                return count($this->createdRows);
            }
        };

        $orders = new class extends OrderMapRepository {
            public function __construct()
            {
            }
            public function findByEmagOrderId(int $a, int $eo): ?OrderMap
            {
                return new OrderMap(1, $a, $eo, 999, 1, null, null);
            }
        };

        $accounts = new class($this->account()) extends AccountRepository {
            public function __construct(public Account $a)
            {
            }
            public function find(int $id): ?Account
            {
                return $this->a;
            }
        };

        $importer = new InvoiceImporter(
            $client,
            $maps,
            $orders,
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23'))
        );

        $count = $importer->run(42);
        self::assertSame(1, $count);
        self::assertCount(1, $maps->createdRows);
        self::assertSame('FC-101', $maps->createdRows[0]->emagInvoiceId);
        self::assertSame(999, $maps->createdRows[0]->wcOrderId);
        self::assertSame(InvoiceMap::TYPE_INVOICE, $maps->createdRows[0]->type);
    }

    public function test_run_returns_zero_when_account_missing(): void
    {
        $client = new class extends InvoiceClient {
            public function __construct()
            {
            }
            public function read(Account $a, array $f = [], int $p = 1, int $pp = 100): array
            {
                return [];
            }
        };

        $maps = new class extends InvoiceMapRepository {
            public function __construct()
            {
            }
        };
        $orders = new class extends OrderMapRepository {
            public function __construct()
            {
            }
        };
        $accounts = new class extends AccountRepository {
            public function __construct()
            {
            }
            public function find(int $id): ?Account
            {
                return null;
            }
        };

        $importer = new InvoiceImporter(
            $client,
            $maps,
            $orders,
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable())
        );
        self::assertSame(0, $importer->run(1));
    }
}
