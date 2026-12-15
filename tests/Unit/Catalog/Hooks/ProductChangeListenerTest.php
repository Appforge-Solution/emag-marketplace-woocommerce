<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog\Hooks;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Catalog\Hooks\ProductChangeListener;
use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Support\NullLogger;
use AppForge\EmagWooCommerce\Tests\Unit\Catalog\WcProductStub;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class ProductChangeListenerTest extends TestCase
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

    private function listing(?int $id, int $accountId, int $product, ?int $variation): Listing
    {
        return new Listing(
            $id,
            $accountId,
            $product,
            $variation,
            null,
            null,
            null,
            SyncStatus::Pending,
            null,
            null,
            null,
            null,
            null,
            null,
        );
    }

    public function test_on_product_change_creates_listing_when_missing_and_schedules(): void
    {
        $stub = new WcProductStub(100);
        $stub->setType('simple');
        Functions\when('wc_get_product')->alias(static fn(): WcProductStub => $stub);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('findByWcProduct')->willReturn(null);
        $listings->expects(self::once())->method('create')->willReturn(77);

        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('allActive')->willReturn([$this->account(42)]);

        $listener = new ProductChangeListener($listings, $accounts, new NullLogger());
        $listener->onProductChange(100);

        self::assertCount(1, $this->scheduled);
        self::assertSame('emag/sync/publish_listing', $this->scheduled[0]['hook']);
        self::assertSame([77], $this->scheduled[0]['args']);
        self::assertSame('emag-catalog', $this->scheduled[0]['group']);
    }

    public function test_on_product_change_reuses_listing_and_sets_pending(): void
    {
        $stub = new WcProductStub(100);
        Functions\when('wc_get_product')->alias(static fn(): WcProductStub => $stub);

        $existing = $this->listing(7, 42, 100, null)->withSyncStatus(SyncStatus::Synced);
        $listings = $this->createMock(ListingRepository::class);
        $listings->method('findByWcProduct')->willReturn($existing);
        $listings->expects(self::once())->method('update')
            ->with(self::callback(static fn(Listing $l): bool => $l->syncStatus === SyncStatus::Pending));
        $listings->expects(self::never())->method('create');

        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('allActive')->willReturn([$this->account(42)]);

        $listener = new ProductChangeListener($listings, $accounts, new NullLogger());
        $listener->onProductChange(100);

        self::assertCount(1, $this->scheduled);
    }

    public function test_on_product_change_skips_variable_parent(): void
    {
        $stub = new WcProductStub(100);
        $stub->setType('variable');
        Functions\when('wc_get_product')->alias(static fn(): WcProductStub => $stub);

        $listings = $this->createMock(ListingRepository::class);
        $listings->expects(self::never())->method('findByWcProduct');
        $accounts = $this->createMock(AccountRepository::class);

        $listener = new ProductChangeListener($listings, $accounts, new NullLogger());
        $listener->onProductChange(100);

        self::assertSame([], $this->scheduled);
    }

    public function test_on_variation_change_schedules_with_parent_and_variation(): void
    {
        $variation = new WcProductStub(101);
        $variation->setParentId(100);
        Functions\when('wc_get_product')->alias(static fn(): WcProductStub => $variation);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('findByWcProduct')->willReturn(null);
        $listings->method('create')->willReturn(88);
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('allActive')->willReturn([$this->account(42)]);

        $listener = new ProductChangeListener($listings, $accounts, new NullLogger());
        $listener->onVariationChange(101);

        self::assertCount(1, $this->scheduled);
        self::assertSame([88], $this->scheduled[0]['args']);
    }

    public function test_schedule_dedup_skips_when_lock_present(): void
    {
        $stub = new WcProductStub(100);
        Functions\when('wc_get_product')->alias(static fn(): WcProductStub => $stub);

        $this->transients['emag_publish_lock_77'] = 1;

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('findByWcProduct')->willReturn(null);
        $listings->method('create')->willReturn(77);
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('allActive')->willReturn([$this->account(42)]);

        $listener = new ProductChangeListener($listings, $accounts, new NullLogger());
        $listener->onProductChange(100);

        self::assertSame([], $this->scheduled);
    }
}
