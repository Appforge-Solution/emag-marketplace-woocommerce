<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Accounts\KeyProvider;
use AppForge\EmagWooCommerce\Api\Resource\OrderClient;
use AppForge\EmagWooCommerce\Container\Container;
use AppForge\EmagWooCommerce\Orders\Admin\MetaBox;
use AppForge\EmagWooCommerce\Orders\Callback\CallbackController;
use AppForge\EmagWooCommerce\Orders\Callback\CallbackHandler;
use AppForge\EmagWooCommerce\Orders\Jobs\OrderSyncJob;
use AppForge\EmagWooCommerce\Orders\OrderAcknowledger;
use AppForge\EmagWooCommerce\Orders\OrderFactory;
use AppForge\EmagWooCommerce\Orders\OrderImporter;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Orders\OrdersServiceProvider;
use AppForge\EmagWooCommerce\Orders\StatusMapper;
use AppForge\EmagWooCommerce\Orders\StatusRegistrar;
use AppForge\EmagWooCommerce\Orders\StockGuard;
use AppForge\EmagWooCommerce\Plugin;
use AppForge\EmagWooCommerce\Support\Encryption;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use PHPUnit\Framework\TestCase;

final class OrdersServiceProviderTest extends TestCase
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

    public function test_register_binds_every_orders_service(): void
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
            new AccountRepository($GLOBALS['wpdb'], new Encryption($raw_key)),
        );

        self::assertInstanceOf(OrderClient::class, $container->get(OrderClient::class));
        self::assertInstanceOf(OrderMapRepository::class, $container->get(OrderMapRepository::class));
        self::assertInstanceOf(StatusMapper::class, $container->get(StatusMapper::class));
        self::assertInstanceOf(StatusRegistrar::class, $container->get(StatusRegistrar::class));
        self::assertInstanceOf(StockGuard::class, $container->get(StockGuard::class));
        self::assertInstanceOf(OrderFactory::class, $container->get(OrderFactory::class));
        self::assertInstanceOf(OrderAcknowledger::class, $container->get(OrderAcknowledger::class));
        self::assertInstanceOf(OrderImporter::class, $container->get(OrderImporter::class));
        self::assertInstanceOf(OrderSyncJob::class, $container->get(OrderSyncJob::class));
        self::assertInstanceOf(MetaBox::class, $container->get(MetaBox::class));
        self::assertInstanceOf(CallbackController::class, $container->get(CallbackController::class));
        self::assertInstanceOf(CallbackHandler::class, $container->get(CallbackHandler::class));
    }

    public function test_register_used_via_fresh_container_directly(): void
    {
        $container = new Container();
        $container->instance(LoggerInterface::class, new NullLogger());

        (new OrdersServiceProvider())->register($container);

        self::assertInstanceOf(StatusMapper::class, $container->get(StatusMapper::class));
        self::assertInstanceOf(StatusRegistrar::class, $container->get(StatusRegistrar::class));
        self::assertInstanceOf(StockGuard::class, $container->get(StockGuard::class));
    }
}
