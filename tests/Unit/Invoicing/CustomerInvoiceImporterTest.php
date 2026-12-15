<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Invoicing;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\CustomerInvoiceClient;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Invoicing\CustomerInvoiceImporter;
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

final class CustomerInvoiceImporterTest extends TestCase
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

    public function test_run_creates_customer_invoice_maps(): void
    {
        $client = new class extends CustomerInvoiceClient {
            public function __construct()
            {
            }
            public function read(Account $a, array $f = []): array
            {
                return [
                    ['number' => 'INV500', 'order_id' => 7001],
                ];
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
                return new OrderMap(1, $a, $eo, 321, 1, null, null);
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

        $importer = new CustomerInvoiceImporter(
            $client,
            $maps,
            $orders,
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23'))
        );

        $count = $importer->run(42);
        self::assertSame(1, $count);
        self::assertSame(InvoiceMap::TYPE_CUSTOMER_INVOICE, $maps->createdRows[0]->type);
        self::assertSame(321, $maps->createdRows[0]->wcOrderId);
    }
}
