<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Stock;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\OfferStockClient;
use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Exceptions\RateLimitException;
use AppForge\EmagWooCommerce\Stock\StockPusher;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class StockPusherTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $options = [];

    /** @var list<array{hook:string, args:array<int,mixed>, group:string, when:int}> */
    private array $scheduled = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        $store = &$this->options;
        Functions\when('get_option')->alias(static function (string $name, mixed $default = false) use (&$store): mixed {
            return $store[$name] ?? $default;
        });
        Functions\when('update_option')->alias(static function (string $name, mixed $value) use (&$store): bool {
            $store[$name] = $value;
            return true;
        });
        Functions\when('delete_option')->alias(static function (string $name) use (&$store): bool {
            unset($store[$name]);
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

    private function account(): Account
    {
        return new Account(42, 'A', Platform::RO, 'u', 'p', true, 1, 1, null, 'UTC', null, null);
    }

    private function listing(?string $emagId): Listing
    {
        return new Listing(
            77,
            42,
            10,
            null,
            $emagId,
            null,
            null,
            SyncStatus::Synced,
            null,
            null,
            null,
            null,
            null,
            null,
        );
    }

    public function test_pushes_current_wc_stock_and_marks_synced(): void
    {
        $product = new class {
            public function get_stock_quantity(): int
            {
                return 12;
            }
        };
        Functions\when('wc_get_product')->alias(static fn() => $product);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing('55555'));
        $listings->expects(self::once())->method('markSynced')
            ->with(77, '55555', '', self::isInstanceOf(DateTimeImmutable::class));

        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn($this->account());

        $client = $this->createMock(OfferStockClient::class);
        $client->expects(self::once())->method('save')
            ->with(self::isInstanceOf(Account::class), 55555, 12, 1);

        $pusher = new StockPusher(
            $listings,
            $accounts,
            $client,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );
        $pusher->run(77);
    }

    public function test_rate_limit_reschedules(): void
    {
        $product = new class {
            public function get_stock_quantity(): int
            {
                return 1;
            }
        };
        Functions\when('wc_get_product')->alias(static fn() => $product);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing('55555'));
        $listings->expects(self::never())->method('markSynced');
        $listings->expects(self::never())->method('markFailed');

        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn($this->account());

        $client = $this->createMock(OfferStockClient::class);
        $client->method('save')->willThrowException(new RateLimitException('slow down', 429));

        $pusher = new StockPusher(
            $listings,
            $accounts,
            $client,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );
        $pusher->run(77);

        self::assertCount(1, $this->scheduled);
        self::assertSame('emag/push/stock', $this->scheduled[0]['hook']);
        self::assertSame([77], $this->scheduled[0]['args']);
    }

    public function test_api_error_marks_listing_failed(): void
    {
        $product = new class {
            public function get_stock_quantity(): int
            {
                return 1;
            }
        };
        Functions\when('wc_get_product')->alias(static fn() => $product);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing('55555'));
        $listings->expects(self::once())->method('markFailed')->with(77, 'boom');

        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn($this->account());

        $client = $this->createMock(OfferStockClient::class);
        $client->method('save')->willThrowException(new ApiException('boom', 500, [], 'offer_stock/55555'));

        $pusher = new StockPusher(
            $listings,
            $accounts,
            $client,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );
        $pusher->run(77);
    }

    public function test_missing_listing_is_a_noop(): void
    {
        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn(null);
        $listings->expects(self::never())->method('markSynced');

        $accounts = $this->createMock(AccountRepository::class);
        $accounts->expects(self::never())->method('find');

        $client = $this->createMock(OfferStockClient::class);
        $client->expects(self::never())->method('save');

        $pusher = new StockPusher(
            $listings,
            $accounts,
            $client,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );
        $pusher->run(77);
    }

    public function test_missing_emag_product_id_skips_push(): void
    {
        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing(null));

        $accounts = $this->createMock(AccountRepository::class);
        $accounts->expects(self::never())->method('find');

        $client = $this->createMock(OfferStockClient::class);
        $client->expects(self::never())->method('save');

        $pusher = new StockPusher(
            $listings,
            $accounts,
            $client,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );
        $pusher->run(77);
    }
}
