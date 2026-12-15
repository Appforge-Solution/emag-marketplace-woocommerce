<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\OfferClient;
use AppForge\EmagWooCommerce\Api\Resource\ProductOfferClient;
use AppForge\EmagWooCommerce\Catalog\CategoryMapper;
use AppForge\EmagWooCommerce\Catalog\CategoryMapping;
use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Catalog\PayloadBuilder;
use AppForge\EmagWooCommerce\Catalog\Publisher;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PublisherTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $options = [];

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
        Functions\when('home_url')->justReturn('https://site.test');
        Functions\when('wp_generate_uuid4')->justReturn('uuid');
        Functions\when('wp_json_encode')->alias(static fn(mixed $v): string|false => json_encode($v));
        Functions\when('wp_get_attachment_url')->alias(static fn(): bool => false);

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

    private function listing(
        ?string $emagProductId = null,
        ?string $hash = null,
        SyncStatus $status = SyncStatus::Pending
    ): Listing {
        return new Listing(
            9,
            42,
            100,
            null,
            $emagProductId,
            null,
            null,
            $status,
            null,
            null,
            null,
            $hash,
            null,
            null,
        );
    }

    private function mapping(): CategoryMapping
    {
        return new CategoryMapping(1, 42, 15, 506, [], null, null, null);
    }

    private function product(): WcProductStub
    {
        $p = new WcProductStub(100);
        $p->setSku('SKU-1');
        $p->setName('W');
        $p->setRegularPrice('10');
        $p->setCategoryIds([15]);
        $p->setMeta('_emag_brand', 'Sample');
        $p->setMeta('_emag_min_sale_price', '5');
        $p->setMeta('_emag_max_sale_price', '15');
        return $p;
    }

    public function test_publish_throws_when_listing_missing(): void
    {
        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->with(9)->willReturn(null);
        $publisher = new Publisher(
            $listings,
            $this->createMock(CategoryMapper::class),
            new PayloadBuilder(),
            $this->createMock(ProductOfferClient::class),
            $this->createMock(OfferClient::class),
            $this->createMock(AccountRepository::class),
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );

        $this->expectException(RuntimeException::class);
        $publisher->publish(9);
    }

    public function test_publish_marks_failed_when_account_missing(): void
    {
        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing());
        $listings->expects(self::once())
            ->method('markFailed')
            ->with(9, 'Account not found');
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn(null);

        $publisher = new Publisher(
            $listings,
            $this->createMock(CategoryMapper::class),
            new PayloadBuilder(),
            $this->createMock(ProductOfferClient::class),
            $this->createMock(OfferClient::class),
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );

        $publisher->publish(9);
    }

    public function test_publish_marks_failed_when_product_missing(): void
    {
        Functions\when('wc_get_product')->alias(static fn(): bool => false);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing());
        $listings->expects(self::once())
            ->method('markFailed')
            ->with(9, 'WC product not found');
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn($this->account());

        $publisher = new Publisher(
            $listings,
            $this->createMock(CategoryMapper::class),
            new PayloadBuilder(),
            $this->createMock(ProductOfferClient::class),
            $this->createMock(OfferClient::class),
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );

        $publisher->publish(9);
    }

    public function test_publish_marks_failed_when_category_mapping_missing(): void
    {
        $product = $this->product();
        Functions\when('wc_get_product')->alias(static fn() => $product);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing());
        $listings->expects(self::once())
            ->method('markFailed')
            ->with(9, 'No category mapping');
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn($this->account());
        $mapper = $this->createMock(CategoryMapper::class);
        $categoryClient = $this->createMock(\AppForge\EmagWooCommerce\Api\Resource\CategoryClient::class);
        $categoryClient->method('read')->willReturn([\AppForge\EmagWooCommerce\Api\Dto\Category::fromApiRow(['id' => 506, 'is_allowed' => 1])]);
        $mapper->method('categories')->willReturn($categoryClient);
        $mapper->method('resolveCategoryMapping')->willReturn(null);

        $publisher = new Publisher(
            $listings,
            $mapper,
            new PayloadBuilder(),
            $this->createMock(ProductOfferClient::class),
            $this->createMock(OfferClient::class),
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );

        $publisher->publish(9);
    }

    public function test_publish_uses_full_path_when_no_emag_product_id(): void
    {
        $product = $this->product();
        Functions\when('wc_get_product')->alias(static fn() => $product);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing());
        $listings->expects(self::once())->method('markSynced');
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn($this->account());
        $mapper = $this->createMock(CategoryMapper::class);
        $categoryClient = $this->createMock(\AppForge\EmagWooCommerce\Api\Resource\CategoryClient::class);
        $categoryClient->method('read')->willReturn([\AppForge\EmagWooCommerce\Api\Dto\Category::fromApiRow(['id' => 506, 'is_allowed' => 1])]);
        $mapper->method('categories')->willReturn($categoryClient);
        $mapper->method('resolveCategoryMapping')->willReturn($this->mapping());
        $mapper->method('buildCharacteristicsPayload')->willReturn([]);
        $productClient = $this->createMock(ProductOfferClient::class);
        $productClient->expects(self::once())
            ->method('save')
            ->willReturn(['id' => 'SKU-1']);
        $offerClient = $this->createMock(OfferClient::class);
        $offerClient->expects(self::never())->method('save');

        $publisher = new Publisher(
            $listings,
            $mapper,
            new PayloadBuilder(),
            $productClient,
            $offerClient,
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );

        $publisher->publish(9);
    }

    public function test_publish_uses_light_path_when_emag_product_id_exists(): void
    {
        $product = $this->product();
        Functions\when('wc_get_product')->alias(static fn() => $product);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing('100'));
        $listings->expects(self::once())->method('markSynced');
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn($this->account());
        $mapper = $this->createMock(CategoryMapper::class);
        $categoryClient = $this->createMock(\AppForge\EmagWooCommerce\Api\Resource\CategoryClient::class);
        $categoryClient->method('read')->willReturn([\AppForge\EmagWooCommerce\Api\Dto\Category::fromApiRow(['id' => 506, 'is_allowed' => 1])]);
        $mapper->method('categories')->willReturn($categoryClient);
        $mapper->method('resolveCategoryMapping')->willReturn($this->mapping());
        $productClient = $this->createMock(ProductOfferClient::class);
        $productClient->expects(self::never())->method('save');
        $offerClient = $this->createMock(OfferClient::class);
        $offerClient->expects(self::once())
            ->method('save')
            ->willReturn(['id' => 'SKU-1']);

        $publisher = new Publisher(
            $listings,
            $mapper,
            new PayloadBuilder(),
            $productClient,
            $offerClient,
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );

        $publisher->publish(9);
    }

    public function test_publish_skips_when_hash_matches_and_status_synced(): void
    {
        $product = $this->product();
        Functions\when('wc_get_product')->alias(static fn() => $product);

        $builder = new PayloadBuilder();
        $mapping = $this->mapping();
        $account = $this->account();

        // Precompute the hash for the light payload.
        $listingPre = $this->listing('100', null, SyncStatus::Synced);
        $payload = $builder->buildLightOfferPayload($listingPre, $product, null);
        $json = json_encode($payload);
        self::assertIsString($json);
        $hash = hash('sha256', $json);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn(
            $this->listing('100', $hash, SyncStatus::Synced),
        );
        $listings->expects(self::never())->method('markSynced');
        $listings->expects(self::never())->method('markFailed');
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn($account);
        $mapper = $this->createMock(CategoryMapper::class);
        $categoryClient = $this->createMock(\AppForge\EmagWooCommerce\Api\Resource\CategoryClient::class);
        $categoryClient->method('read')->willReturn([\AppForge\EmagWooCommerce\Api\Dto\Category::fromApiRow(['id' => 506, 'is_allowed' => 1])]);
        $mapper->method('categories')->willReturn($categoryClient);
        $mapper->method('resolveCategoryMapping')->willReturn($mapping);
        $offerClient = $this->createMock(OfferClient::class);
        $offerClient->expects(self::never())->method('save');

        $publisher = new Publisher(
            $listings,
            $mapper,
            $builder,
            $this->createMock(ProductOfferClient::class),
            $offerClient,
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );

        $publisher->publish(9);
    }

    public function test_publish_marks_failed_and_rethrows_on_api_exception(): void
    {
        $product = $this->product();
        Functions\when('wc_get_product')->alias(static fn() => $product);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('find')->willReturn($this->listing());
        $listings->expects(self::once())->method('markFailed');
        $listings->expects(self::never())->method('markSynced');
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('find')->willReturn($this->account());
        $mapper = $this->createMock(CategoryMapper::class);
        $categoryClient = $this->createMock(\AppForge\EmagWooCommerce\Api\Resource\CategoryClient::class);
        $categoryClient->method('read')->willReturn([\AppForge\EmagWooCommerce\Api\Dto\Category::fromApiRow(['id' => 506, 'is_allowed' => 1])]);
        $mapper->method('categories')->willReturn($categoryClient);
        $mapper->method('resolveCategoryMapping')->willReturn($this->mapping());
        $mapper->method('buildCharacteristicsPayload')->willReturn([]);
        $productClient = $this->createMock(ProductOfferClient::class);
        $productClient->method('save')->willThrowException(
            new ApiException('boom', 500, [], 'product_offer/save'),
        );

        $publisher = new Publisher(
            $listings,
            $mapper,
            new PayloadBuilder(),
            $productClient,
            $this->createMock(OfferClient::class),
            $accounts,
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );

        $this->expectException(ApiException::class);
        $publisher->publish(9);
    }
}
