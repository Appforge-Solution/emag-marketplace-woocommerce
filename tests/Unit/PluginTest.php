<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Accounts\KeyProvider;
use AppForge\EmagWooCommerce\Admin\Menu;
use AppForge\EmagWooCommerce\Api\ApiClient\EmagApiClientFactory;
use AppForge\EmagWooCommerce\Api\RateLimiter\RateLimitConfig;
use AppForge\EmagWooCommerce\Api\RateLimiter\RateLimiter;
use AppForge\EmagWooCommerce\Api\Resource\AddressesClient;
use AppForge\EmagWooCommerce\Api\Resource\CategoryClient;
use AppForge\EmagWooCommerce\Api\Resource\CourierAccountsClient;
use AppForge\EmagWooCommerce\Api\Resource\HandlingTimeClient;
use AppForge\EmagWooCommerce\Api\Resource\LocalityClient;
use AppForge\EmagWooCommerce\Api\Resource\VatClient;
use AppForge\EmagWooCommerce\Cache\ReferenceCache;
use AppForge\EmagWooCommerce\Catalog\CategoryMapper;
use AppForge\EmagWooCommerce\Catalog\CategoryMappingRepository;
use AppForge\EmagWooCommerce\Catalog\CharacteristicResolver;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Catalog\PayloadBuilder;
use AppForge\EmagWooCommerce\Catalog\Publisher;
use AppForge\EmagWooCommerce\Http\HttpClient;
use AppForge\EmagWooCommerce\Orders\OrderAcknowledger;
use AppForge\EmagWooCommerce\Orders\OrderFactory;
use AppForge\EmagWooCommerce\Orders\OrderImporter;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Orders\StatusMapper;
use AppForge\EmagWooCommerce\Plugin;
use AppForge\EmagWooCommerce\Support\Encryption;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use AppForge\EmagWooCommerce\Sync\ReferenceCacheSync;
use Brain\Monkey;
use Brain\Monkey\Actions;
use PHPUnit\Framework\TestCase;

final class PluginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Plugin::reset();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        Plugin::reset();
        parent::tearDown();
    }

    public function test_boot_is_idempotent(): void
    {
        $plugin = Plugin::instance();
        $plugin->boot();
        $plugin->boot();

        self::assertTrue($plugin->isBooted());
    }

    public function test_container_has_default_bindings(): void
    {
        $plugin = Plugin::instance();
        $plugin->container()->instance(LoggerInterface::class, new NullLogger());

        self::assertInstanceOf(LoggerInterface::class, $plugin->container()->get(LoggerInterface::class));
        self::assertInstanceOf(HttpClient::class, $plugin->container()->get(HttpClient::class));
    }

    public function test_boot_registers_hpos_compat_hook(): void
    {
        Actions\expectAdded('before_woocommerce_init')->once();
        Actions\expectAdded('plugins_loaded')->once();
        Actions\expectAdded('admin_menu')->atLeast()->once();

        $plugin = Plugin::instance();
        $plugin->boot();

        self::assertTrue($plugin->isBooted());
    }

    public function test_container_exposes_accounts_services(): void
    {
        $plugin    = Plugin::instance();
        $container = $plugin->container();

        $raw_key = str_repeat('x', 32);

        // Pre-seed services whose factories would otherwise touch wpdb or real encryption.
        $container->instance(LoggerInterface::class, new NullTestLogger());
        $container->instance(Encryption::class, new Encryption($raw_key));
        $container->instance(
            KeyProvider::class,
            new KeyProvider(static fn(string $name): ?string => $raw_key)
        );
        $container->instance(
            AccountRepository::class,
            new AccountRepository(new \wpdb(), new Encryption($raw_key))
        );

        self::assertInstanceOf(Menu::class, $container->get(Menu::class));
        self::assertInstanceOf(KeyProvider::class, $container->get(KeyProvider::class));
        self::assertInstanceOf(Encryption::class, $container->get(Encryption::class));
        self::assertInstanceOf(AccountRepository::class, $container->get(AccountRepository::class));
    }

    public function test_container_resolves_api_client_and_reference_cache_services(): void
    {
        $plugin    = Plugin::instance();
        $container = $plugin->container();

        $raw_key = str_repeat('x', 32);

        $container->instance(LoggerInterface::class, new NullTestLogger());
        $container->instance(Encryption::class, new Encryption($raw_key));
        $container->instance(KeyProvider::class, new KeyProvider(static fn(string $name): ?string => $raw_key));
        // Point the cache bindings at a bare wpdb stub; we're asserting wiring, not behaviour.
        $GLOBALS['wpdb'] = new \wpdb();

        self::assertInstanceOf(RateLimitConfig::class, $container->get(RateLimitConfig::class));
        self::assertInstanceOf(RateLimiter::class, $container->get(RateLimiter::class));
        self::assertInstanceOf(EmagApiClientFactory::class, $container->get(EmagApiClientFactory::class));
        self::assertInstanceOf(ReferenceCache::class, $container->get(ReferenceCache::class));
        self::assertInstanceOf(CategoryClient::class, $container->get(CategoryClient::class));
        self::assertInstanceOf(VatClient::class, $container->get(VatClient::class));
        self::assertInstanceOf(HandlingTimeClient::class, $container->get(HandlingTimeClient::class));
        self::assertInstanceOf(LocalityClient::class, $container->get(LocalityClient::class));
        self::assertInstanceOf(CourierAccountsClient::class, $container->get(CourierAccountsClient::class));
        self::assertInstanceOf(AddressesClient::class, $container->get(AddressesClient::class));
        self::assertInstanceOf(ReferenceCacheSync::class, $container->get(ReferenceCacheSync::class));
    }

    public function test_container_resolves_catalog_services(): void
    {
        $plugin    = Plugin::instance();
        $container = $plugin->container();

        $raw_key = str_repeat('x', 32);
        $container->instance(LoggerInterface::class, new NullTestLogger());
        $container->instance(Encryption::class, new Encryption($raw_key));
        $container->instance(KeyProvider::class, new KeyProvider(static fn(string $name): ?string => $raw_key));
        $GLOBALS['wpdb'] = new \wpdb();
        $container->instance(
            AccountRepository::class,
            new AccountRepository($GLOBALS['wpdb'], new Encryption($raw_key)),
        );

        self::assertInstanceOf(ListingRepository::class, $container->get(ListingRepository::class));
        self::assertInstanceOf(CategoryMappingRepository::class, $container->get(CategoryMappingRepository::class));
        self::assertInstanceOf(CharacteristicResolver::class, $container->get(CharacteristicResolver::class));
        self::assertInstanceOf(CategoryMapper::class, $container->get(CategoryMapper::class));
        self::assertInstanceOf(PayloadBuilder::class, $container->get(PayloadBuilder::class));
        self::assertInstanceOf(Publisher::class, $container->get(Publisher::class));
    }

    public function test_container_resolves_orders_services(): void
    {
        $plugin    = Plugin::instance();
        $container = $plugin->container();

        $raw_key = str_repeat('x', 32);
        $container->instance(LoggerInterface::class, new NullTestLogger());
        $container->instance(Encryption::class, new Encryption($raw_key));
        $container->instance(KeyProvider::class, new KeyProvider(static fn(string $name): ?string => $raw_key));
        $GLOBALS['wpdb'] = new \wpdb();
        $container->instance(
            AccountRepository::class,
            new AccountRepository($GLOBALS['wpdb'], new Encryption($raw_key)),
        );

        self::assertInstanceOf(OrderMapRepository::class, $container->get(OrderMapRepository::class));
        self::assertInstanceOf(StatusMapper::class, $container->get(StatusMapper::class));
        self::assertInstanceOf(OrderFactory::class, $container->get(OrderFactory::class));
        self::assertInstanceOf(OrderAcknowledger::class, $container->get(OrderAcknowledger::class));
        self::assertInstanceOf(OrderImporter::class, $container->get(OrderImporter::class));
    }

    public function test_container_resolves_stock_services(): void
    {
        $plugin    = Plugin::instance();
        $container = $plugin->container();

        $raw_key = str_repeat('x', 32);
        $container->instance(LoggerInterface::class, new NullTestLogger());
        $container->instance(Encryption::class, new Encryption($raw_key));
        $container->instance(KeyProvider::class, new KeyProvider(static fn(string $name): ?string => $raw_key));
        $GLOBALS['wpdb'] = new \wpdb();
        $container->instance(
            AccountRepository::class,
            new AccountRepository($GLOBALS['wpdb'], new Encryption($raw_key)),
        );

        self::assertInstanceOf(\AppForge\EmagWooCommerce\Api\Resource\OfferStockClient::class, $container->get(\AppForge\EmagWooCommerce\Api\Resource\OfferStockClient::class));
        self::assertInstanceOf(\AppForge\EmagWooCommerce\Stock\StockSyncListener::class, $container->get(\AppForge\EmagWooCommerce\Stock\StockSyncListener::class));
        self::assertInstanceOf(\AppForge\EmagWooCommerce\Stock\StockPusher::class, $container->get(\AppForge\EmagWooCommerce\Stock\StockPusher::class));
    }
}

/**
 * Minimal logger used by PluginTest overrides.
 *
 * @internal
 */
final class NullTestLogger implements LoggerInterface
{
    public function debug(string $message, array $context = []): void
    {
    }

    public function info(string $message, array $context = []): void
    {
    }

    public function warning(string $message, array $context = []): void
    {
    }

    public function error(string $message, array $context = []): void
    {
    }

    public function critical(string $message, array $context = []): void
    {
    }
}
