<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\OrderClient;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Orders\EmagOrder;
use AppForge\EmagWooCommerce\Orders\OrderAcknowledger;
use AppForge\EmagWooCommerce\Orders\OrderFactory;
use AppForge\EmagWooCommerce\Orders\OrderImporter;
use AppForge\EmagWooCommerce\Orders\OrderMap;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Orders\StatusMapper;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use WC_Order;

final class OrderImporterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('as_enqueue_async_action')->justReturn(1);
        Functions\when('wp_json_encode')->alias(static fn(mixed $v): string|false => json_encode($v));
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

    public function test_run_reads_pages_maps_orders_and_acknowledges_new(): void
    {
        $account = $this->account();

        $order_client = new class extends OrderClient {
            /** @var list<list<array<string, mixed>>> */
            public array $pages = [];

            public int $acks = 0;

            public function __construct()
            {
            }

            public function read(Account $a, array $f = [], int $p = 1, int $pp = 100): array
            {
                return $this->pages[$p - 1] ?? [];
            }

            public function acknowledge(Account $a, int $id): void
            {
                $this->acks++;
            }
        };
        $order_client->pages = [
            [
                ['id' => 1001, 'status' => 1, 'type' => 3, 'products' => []],
                ['id' => 1002, 'status' => 2, 'type' => 3, 'products' => []],
            ],
        ];

        $stub = new WcOrderStub(5001);
        $factory = new class ($stub) extends OrderFactory {
            public int $calls = 0;
            /** @param WcOrderStub $stub */
            public function __construct(public WcOrderStub $stub)
            {
            }
            public function createOrUpdateWcOrder(Account $a, EmagOrder $o, ?OrderMap $m): WC_Order
            {
                $this->calls++;
                return $this->stub;
            }
        };

        $repo = new class extends OrderMapRepository {
            /** @var list<OrderMap> */
            public array $created = [];
            /** @var list<array{id:int, status:int}> */
            public array $updated = [];
            public function __construct()
            {
            }
            public function findByEmagOrderId(int $a, int $e): ?OrderMap
            {
                return null;
            }
            public function create(OrderMap $m): int
            {
                $this->created[] = $m;
                return count($this->created);
            }
            public function updateStatus(int $id, int $s, DateTimeImmutable $now): void
            {
                $this->updated[] = ['id' => $id, 'status' => $s];
            }
        };

        $acknowledger = new OrderAcknowledger($order_client, new NullLogger());

        $accounts = new class ($account) extends AccountRepository {
            public function __construct(public Account $a)
            {
            }
            public function find(int $id): ?Account
            {
                return 42 === $id ? $this->a : null;
            }
        };

        $importer = new OrderImporter(
            $order_client,
            $factory,
            $repo,
            $acknowledger,
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );

        $options = [];
        Functions\when('get_option')->alias(static function (string $n, mixed $d = false) use (&$options): mixed {
            return $options[$n] ?? $d;
        });
        Functions\when('update_option')->alias(static function (string $n, mixed $v) use (&$options): bool {
            $options[$n] = $v;
            return true;
        });
        Functions\when('home_url')->justReturn('https://test');
        Functions\when('wp_generate_uuid4')->justReturn('uuid');

        $processed = $importer->run(42);

        self::assertSame(2, $processed);
        self::assertCount(2, $repo->created);
        self::assertSame(1, $order_client->acks);
        self::assertSame(2, $factory->calls);
    }

    public function test_run_returns_zero_when_account_missing(): void
    {
        $accounts = new class extends AccountRepository {
            public function __construct()
            {
            }
            public function find(int $id): ?Account
            {
                return null;
            }
        };

        $options = [];
        Functions\when('get_option')->alias(static function (string $n, mixed $d = false) use (&$options): mixed {
            return $options[$n] ?? $d;
        });
        Functions\when('update_option')->alias(static function (): bool {
            return true;
        });
        Functions\when('home_url')->justReturn('https://test');
        Functions\when('wp_generate_uuid4')->justReturn('uuid');

        $client = new class extends OrderClient {
            public function __construct()
            {
            }
        };
        $factory = new class extends OrderFactory {
            public function __construct()
            {
            }
        };
        $repo = new class extends OrderMapRepository {
            public function __construct()
            {
            }
        };

        $importer = new OrderImporter(
            $client,
            $factory,
            $repo,
            new OrderAcknowledger($client, new NullLogger()),
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable()),
        );

        self::assertSame(0, $importer->run(99));
    }
}
