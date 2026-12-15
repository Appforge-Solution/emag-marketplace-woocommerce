<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Stock;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Stock\StockSyncListener;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class StockSyncListenerTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $transients = [];

    /** @var list<array{hook:string, args:array<int,mixed>, group:string, when:int}> */
    private array $scheduled = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        $store = &$this->transients;
        Functions\when('get_transient')->alias(static function (string $name) use (&$store): mixed {
            return $store[$name] ?? false;
        });
        Functions\when('set_transient')->alias(static function (string $name, mixed $value, int $ttl) use (&$store): bool {
            $store[$name] = $value;
            return true;
        });
        $scheduled = &$this->scheduled;
        Functions\when('as_schedule_single_action')->alias(static function (int $when, string $hook, array $args, string $group) use (&$scheduled): int {
            $scheduled[] = ['hook' => $hook, 'args' => $args, 'group' => $group, 'when' => $when];
            return 1;
        });
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function account(int $id): Account
    {
        return new Account($id, 'A', Platform::RO, 'u', 'p', true, 1, 1, null, 'UTC', null, null);
    }

    private function listing(int $id, int $accountId, int $product, ?int $variation): Listing
    {
        return new Listing($id, $accountId, $product, $variation, null, null, null, SyncStatus::Synced, null, null, null, null, null, null);
    }

    public function test_on_product_stock_change_schedules_push_per_account(): void
    {
        $listings = $this->createMock(ListingRepository::class);
        $listings->method('findByWcProduct')
            ->willReturnCallback(fn(int $aid): ?Listing => $this->listing(100 + $aid, $aid, 42, null));

        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('allActive')->willReturn([$this->account(1), $this->account(2)]);

        $listener = new StockSyncListener($listings, $accounts, new NullLogger());
        $listener->onProductStockChange(42);

        self::assertCount(2, $this->scheduled);
        self::assertSame('emag/push/stock', $this->scheduled[0]['hook']);
        self::assertSame('emag-stock', $this->scheduled[0]['group']);
        self::assertSame([101], $this->scheduled[0]['args']);
        self::assertSame([102], $this->scheduled[1]['args']);
    }

    public function test_on_variation_stock_change_schedules_per_account_with_variation(): void
    {
        $listings = $this->createMock(ListingRepository::class);
        $listings->method('findByWcProduct')
            ->willReturnCallback(function (int $aid, int $productId, ?int $variation): ?Listing {
                self::assertSame(10, $productId);
                self::assertSame(55, $variation);
                return $this->listing(500 + $aid, $aid, 10, 55);
            });

        // wc_get_product returns a variation-like object with get_parent_id()
        $variation = new class {
            public function get_parent_id(): int
            {
                return 10;
            }
        };
        Functions\when('wc_get_product')->alias(static fn() => $variation);

        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('allActive')->willReturn([$this->account(7)]);

        $listener = new StockSyncListener($listings, $accounts, new NullLogger());
        $listener->onVariationStockChange(55);

        self::assertCount(1, $this->scheduled);
        self::assertSame([507], $this->scheduled[0]['args']);
    }

    public function test_lock_deduplicates_rapid_changes(): void
    {
        $listings = $this->createMock(ListingRepository::class);
        $listings->method('findByWcProduct')->willReturn($this->listing(77, 42, 10, null));

        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('allActive')->willReturn([$this->account(42)]);

        $listener = new StockSyncListener($listings, $accounts, new NullLogger());
        $listener->onProductStockChange(10);
        $listener->onProductStockChange(10);

        self::assertCount(1, $this->scheduled);
    }

    public function test_missing_listing_schedules_nothing(): void
    {
        $listings = $this->createMock(ListingRepository::class);
        $listings->method('findByWcProduct')->willReturn(null);

        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('allActive')->willReturn([$this->account(42)]);

        $listener = new StockSyncListener($listings, $accounts, new NullLogger());
        $listener->onProductStockChange(10);

        self::assertSame([], $this->scheduled);
    }
}
