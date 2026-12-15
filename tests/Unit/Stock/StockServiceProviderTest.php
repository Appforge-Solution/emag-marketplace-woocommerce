<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Stock;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Accounts\KeyProvider;
use AppForge\EmagWooCommerce\Api\Resource\OfferStockClient;
use AppForge\EmagWooCommerce\Plugin;
use AppForge\EmagWooCommerce\Stock\StockPusher;
use AppForge\EmagWooCommerce\Stock\StockServiceProvider;
use AppForge\EmagWooCommerce\Stock\StockSyncListener;
use AppForge\EmagWooCommerce\Support\Encryption;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use PHPUnit\Framework\TestCase;

final class StockServiceProviderTest extends TestCase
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

    public function test_register_binds_stock_services(): void
    {
        $raw_key = str_repeat('x', 32);
        $plugin = Plugin::instance();
        $container = $plugin->container();
        $container->instance(LoggerInterface::class, new NullLogger());
        $container->instance(Encryption::class, new Encryption($raw_key));
        $container->instance(
            KeyProvider::class,
            new KeyProvider(static fn(string $name): ?string => $raw_key)
        );
        $GLOBALS['wpdb'] = new \wpdb();
        $container->instance(
            AccountRepository::class,
            new AccountRepository($GLOBALS['wpdb'], new Encryption($raw_key))
        );

        (new StockServiceProvider())->register($container);

        self::assertInstanceOf(OfferStockClient::class, $container->get(OfferStockClient::class));
        self::assertInstanceOf(StockSyncListener::class, $container->get(StockSyncListener::class));
        self::assertInstanceOf(StockPusher::class, $container->get(StockPusher::class));
    }
}
