<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Shipping;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Accounts\KeyProvider;
use AppForge\EmagWooCommerce\Api\Resource\AwbClient;
use AppForge\EmagWooCommerce\Api\Resource\AwbPackageClient;
use AppForge\EmagWooCommerce\Api\Resource\OrderVolumetryClient;
use AppForge\EmagWooCommerce\Plugin;
use AppForge\EmagWooCommerce\Shipping\AddressResolver;
use AppForge\EmagWooCommerce\Shipping\AwbMapRepository;
use AppForge\EmagWooCommerce\Shipping\AwbService;
use AppForge\EmagWooCommerce\Shipping\LocalityResolver;
use AppForge\EmagWooCommerce\Shipping\PackageService;
use AppForge\EmagWooCommerce\Shipping\PdfDownloader;
use AppForge\EmagWooCommerce\Shipping\ShippingServiceProvider;
use AppForge\EmagWooCommerce\Support\Encryption;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use PHPUnit\Framework\TestCase;

final class ShippingServiceProviderTest extends TestCase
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

    public function test_register_binds_shipping_services(): void
    {
        $raw_key = str_repeat('x', 32);
        $plugin = Plugin::instance();
        $container = $plugin->container();
        $container->instance(LoggerInterface::class, new NullLogger());
        $container->instance(Encryption::class, new Encryption($raw_key));
        $container->instance(KeyProvider::class, new KeyProvider(static fn(string $name): ?string => $raw_key));
        $GLOBALS['wpdb'] = new \wpdb();
        $container->instance(
            AccountRepository::class,
            new AccountRepository($GLOBALS['wpdb'], new Encryption($raw_key))
        );

        (new ShippingServiceProvider())->register($container);

        self::assertInstanceOf(AwbClient::class, $container->get(AwbClient::class));
        self::assertInstanceOf(AwbPackageClient::class, $container->get(AwbPackageClient::class));
        self::assertInstanceOf(OrderVolumetryClient::class, $container->get(OrderVolumetryClient::class));
        self::assertInstanceOf(AwbMapRepository::class, $container->get(AwbMapRepository::class));
        self::assertInstanceOf(PackageService::class, $container->get(PackageService::class));
        self::assertInstanceOf(AddressResolver::class, $container->get(AddressResolver::class));
        self::assertInstanceOf(LocalityResolver::class, $container->get(LocalityResolver::class));
        self::assertInstanceOf(AwbService::class, $container->get(AwbService::class));
        self::assertInstanceOf(PdfDownloader::class, $container->get(PdfDownloader::class));
    }
}
