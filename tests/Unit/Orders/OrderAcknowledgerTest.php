<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Api\Resource\OrderClient;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Orders\OrderAcknowledger;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use PHPUnit\Framework\TestCase;

final class OrderAcknowledgerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Brain\Monkey\setUp();
        \Brain\Monkey\Functions\when('as_enqueue_async_action')->justReturn(1);
    }

    protected function tearDown(): void
    {
        \Brain\Monkey\tearDown();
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

    public function test_acknowledge_calls_client(): void
    {
        $called = [];
        $client = new class ($called) extends OrderClient {
            /** @param array<int, mixed> $calls */
            public function __construct(public array &$calls)
            {
            }

            public function acknowledge(Account $account, int $emag_order_id): void
            {
                $this->calls[] = $emag_order_id;
            }
        };

        $ack = new OrderAcknowledger($client, new NullLogger());
        $ack->acknowledge($this->account(), 1001);

        self::assertSame([1001], $called);
    }

    public function test_acknowledge_logs_warning_and_swallows_api_exception(): void
    {
        $client = new class extends OrderClient {
            public function __construct()
            {
            }

            public function acknowledge(Account $account, int $emag_order_id): void
            {
                throw new ApiException('boom', 500);
            }
        };

        $logger = new class implements LoggerInterface {
            public int $warnings = 0;
            public function debug(string $m, array $c = []): void {}
            public function info(string $m, array $c = []): void {}
            public function warning(string $m, array $c = []): void { $this->warnings++; }
            public function error(string $m, array $c = []): void {}
            public function critical(string $m, array $c = []): void {}
        };

        (new OrderAcknowledger($client, $logger))->acknowledge($this->account(), 42);

        self::assertSame(1, $logger->warnings);
    }
}
