<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Accounts\KeyProvider;
use AppForge\EmagWooCommerce\Api\Resource\DocumentationClient;
use AppForge\EmagWooCommerce\Api\Resource\MeasurementsClient;
use AppForge\EmagWooCommerce\Api\Resource\OfferClient;
use AppForge\EmagWooCommerce\Api\Resource\ProductOfferClient;
use AppForge\EmagWooCommerce\Catalog\Admin\CategoryMappingPage;
use AppForge\EmagWooCommerce\Catalog\Admin\ListingsPage;
use AppForge\EmagWooCommerce\Catalog\Admin\ProductTab;
use AppForge\EmagWooCommerce\Catalog\CatalogServiceProvider;
use AppForge\EmagWooCommerce\Catalog\CategoryMapper;
use AppForge\EmagWooCommerce\Catalog\CategoryMappingRepository;
use AppForge\EmagWooCommerce\Catalog\CharacteristicResolver;
use AppForge\EmagWooCommerce\Catalog\EanMatcher;
use AppForge\EmagWooCommerce\Catalog\Hooks\ProductChangeListener;
use AppForge\EmagWooCommerce\Catalog\Jobs\PublishListingJob;
use AppForge\EmagWooCommerce\Catalog\Jobs\ReadValidationJob;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Catalog\PayloadBuilder;
use AppForge\EmagWooCommerce\Catalog\Publisher;
use AppForge\EmagWooCommerce\Catalog\ValidationStatusReader;
use AppForge\EmagWooCommerce\Container\Container;
use AppForge\EmagWooCommerce\Plugin;
use AppForge\EmagWooCommerce\Support\Encryption;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use PHPUnit\Framework\TestCase;

final class CatalogServiceProviderTest extends TestCase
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

    public function test_register_binds_every_catalog_service(): void
    {
        $raw_key = str_repeat('x', 32);
        $plugin = Plugin::instance();
        $container = $plugin->container();

        // Pre-seed services that would otherwise touch wpdb / encryption.
        $container->instance(LoggerInterface::class, new NullLogger());
        $container->instance(Encryption::class, new Encryption($raw_key));
        $container->instance(
            KeyProvider::class,
            new KeyProvider(static fn(string $name): ?string => $raw_key),
        );
        $GLOBALS['wpdb'] = new \wpdb();

        // Repository that reads global $wpdb needs a real wpdb stub; rebind the
        // repository to use our $GLOBALS['wpdb'] rather than the factory-seeded one.
        $container->instance(
            AccountRepository::class,
            new AccountRepository($GLOBALS['wpdb'], new Encryption($raw_key)),
        );

        // Assertions cover every catalog service bound by the provider.
        self::assertInstanceOf(ProductOfferClient::class, $container->get(ProductOfferClient::class));
        self::assertInstanceOf(OfferClient::class, $container->get(OfferClient::class));
        self::assertInstanceOf(MeasurementsClient::class, $container->get(MeasurementsClient::class));
        self::assertInstanceOf(DocumentationClient::class, $container->get(DocumentationClient::class));
        self::assertInstanceOf(ListingRepository::class, $container->get(ListingRepository::class));
        self::assertInstanceOf(CategoryMappingRepository::class, $container->get(CategoryMappingRepository::class));
        self::assertInstanceOf(CharacteristicResolver::class, $container->get(CharacteristicResolver::class));
        self::assertInstanceOf(CategoryMapper::class, $container->get(CategoryMapper::class));
        self::assertInstanceOf(PayloadBuilder::class, $container->get(PayloadBuilder::class));
        self::assertInstanceOf(Publisher::class, $container->get(Publisher::class));
        self::assertInstanceOf(EanMatcher::class, $container->get(EanMatcher::class));
        self::assertInstanceOf(ValidationStatusReader::class, $container->get(ValidationStatusReader::class));
        self::assertInstanceOf(ProductChangeListener::class, $container->get(ProductChangeListener::class));
        self::assertInstanceOf(PublishListingJob::class, $container->get(PublishListingJob::class));
        self::assertInstanceOf(ReadValidationJob::class, $container->get(ReadValidationJob::class));
        self::assertInstanceOf(ListingsPage::class, $container->get(ListingsPage::class));
        self::assertInstanceOf(CategoryMappingPage::class, $container->get(CategoryMappingPage::class));
        self::assertInstanceOf(ProductTab::class, $container->get(ProductTab::class));
    }

    public function test_register_used_via_fresh_container_directly(): void
    {
        $raw_key = str_repeat('x', 32);
        $container = new Container();
        $container->instance(LoggerInterface::class, new NullLogger());
        $container->instance(Encryption::class, new Encryption($raw_key));
        $container->instance(
            KeyProvider::class,
            new KeyProvider(static fn(string $name): ?string => $raw_key),
        );

        (new CatalogServiceProvider())->register($container);

        self::assertInstanceOf(CharacteristicResolver::class, $container->get(CharacteristicResolver::class));
        self::assertInstanceOf(PayloadBuilder::class, $container->get(PayloadBuilder::class));
    }
}
