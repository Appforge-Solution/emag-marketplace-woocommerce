<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Rma;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\RmaClient;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Orders\OrderMap;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Rma\Rma;
use AppForge\EmagWooCommerce\Rma\RmaImporter;
use AppForge\EmagWooCommerce\Rma\RmaMap;
use AppForge\EmagWooCommerce\Rma\RmaMapRepository;
use AppForge\EmagWooCommerce\Rma\RmaStatus;
use AppForge\EmagWooCommerce\Rma\WcRefundLinker;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use AppForge\EmagWooCommerce\Tests\Unit\Orders\WcOrderStub;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class RmaImporterTest extends TestCase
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

    private function account(): Account
    {
        return new Account(
            id: 42,
            name: 'n',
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

    public function test_run_creates_rma_map_and_refund_on_terminal_status(): void
    {
        $account = $this->account();

        $rma_client = new class extends RmaClient {
            /** @var list<array<string, mixed>> */
            public array $rows = [];
            public function __construct()
            {
            }
            public function read(Account $a, array $filters = [], int $page = 1, int $per_page = 100): array
            {
                return 1 === $page ? $this->rows : [];
            }
        };
        $rma_client->rows = [
            [
                'emag_id' => 555,
                'order_id' => 1001,
                'return_type' => 3, 'request_status' => RmaStatus::Finalised->value,
                'reason' => 'damaged',
                'products' => [['product_id' => 1, 'part_number_key' => 'SKU-A', 'quantity' => 1, 'unit_price' => 50.0]],
            ],
        ];

        $rma_maps = new class extends RmaMapRepository {
            public int $lastId = 0;
            public int $linkedRefundId = 0;
            public int $linkedMapId = 0;
            public function __construct()
            {
            }
            public function findByEmagRmaId(int $account_id, int $emag_rma_id): ?RmaMap
            {
                return null;
            }
            public function create(RmaMap $map): int
            {
                $this->lastId = 777;
                return 777;
            }
            public function updateStatus(int $map_id, int $status, DateTimeImmutable $at): void
            {
            }
            public function linkRefund(int $map_id, int $wc_refund_id): void
            {
                $this->linkedMapId = $map_id;
                $this->linkedRefundId = $wc_refund_id;
            }
        };

        $order_maps = new class extends OrderMapRepository {
            public function __construct()
            {
            }
            public function findByEmagOrderId(int $account_id, int $emag_order_id): ?OrderMap
            {
                return new OrderMap(1, $account_id, $emag_order_id, 42, 1, null, null);
            }
        };

        $accounts = new class($account) extends AccountRepository {
            public function __construct(public Account $a)
            {
            }
            public function find(int $id): ?Account
            {
                return $this->a;
            }
        };

        $linker = new class extends WcRefundLinker {
            public function __construct()
            {
                parent::__construct(new NullLogger());
            }
            public function createRefund(\WC_Order $order, Rma $rma, array $products): int
            {
                return 9000;
            }
        };

        Functions\when('wc_get_order')->alias(static fn(int $id): \WC_Order => new WcOrderStub($id));

        $importer = new RmaImporter(
            $rma_client,
            $rma_maps,
            $order_maps,
            $linker,
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2024-05-01'))
        );

        $count = $importer->run(42);
        self::assertSame(1, $count);
        self::assertSame(777, $rma_maps->linkedMapId);
        self::assertSame(9000, $rma_maps->linkedRefundId);
    }

    public function test_run_returns_zero_when_account_missing(): void
    {
        $rma_client = new class extends RmaClient {
            public function __construct()
            {
            }
            public function read(Account $a, array $filters = [], int $page = 1, int $per_page = 100): array
            {
                return [];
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
        $rma_maps = new class extends RmaMapRepository {
            public function __construct()
            {
            }
        };
        $order_maps = new class extends OrderMapRepository {
            public function __construct()
            {
            }
        };
        $linker = new class extends WcRefundLinker {
            public function __construct()
            {
                parent::__construct(new NullLogger());
            }
        };

        $importer = new RmaImporter(
            $rma_client,
            $rma_maps,
            $order_maps,
            $linker,
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2024-05-01'))
        );

        self::assertSame(0, $importer->run(99));
    }
}
