<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Invoicing;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Accounts\KeyProvider;
use AppForge\EmagWooCommerce\Api\Resource\CustomerInvoiceClient;
use AppForge\EmagWooCommerce\Api\Resource\InvoiceCategoriesClient;
use AppForge\EmagWooCommerce\Api\Resource\InvoiceClient;
use AppForge\EmagWooCommerce\Invoicing\Admin\OrderMetaBoxSection;
use AppForge\EmagWooCommerce\Invoicing\CustomerInvoiceImporter;
use AppForge\EmagWooCommerce\Invoicing\InvoiceImporter;
use AppForge\EmagWooCommerce\Invoicing\InvoiceMapRepository;
use AppForge\EmagWooCommerce\Invoicing\InvoicingServiceProvider;
use AppForge\EmagWooCommerce\Invoicing\Jobs\InvoiceSyncJob;
use AppForge\EmagWooCommerce\Plugin;
use AppForge\EmagWooCommerce\Support\Encryption;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use PHPUnit\Framework\TestCase;

final class InvoicingServiceProviderTest extends TestCase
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

    public function test_register_binds(): void
    {
        $raw_key = str_repeat('x', 32);
        $plugin = Plugin::instance();
        $container = $plugin->container();
        $container->instance(LoggerInterface::class, new NullLogger());
        $container->instance(Encryption::class, new Encryption($raw_key));
        $container->instance(KeyProvider::class, new KeyProvider(static fn(string $n): ?string => $raw_key));
        $GLOBALS['wpdb'] = new \wpdb();
        $container->instance(
            AccountRepository::class,
            new AccountRepository($GLOBALS['wpdb'], new Encryption($raw_key))
        );

        (new InvoicingServiceProvider())->register($container);

        self::assertInstanceOf(InvoiceClient::class, $container->get(InvoiceClient::class));
        self::assertInstanceOf(CustomerInvoiceClient::class, $container->get(CustomerInvoiceClient::class));
        self::assertInstanceOf(InvoiceCategoriesClient::class, $container->get(InvoiceCategoriesClient::class));
        self::assertInstanceOf(InvoiceMapRepository::class, $container->get(InvoiceMapRepository::class));
        self::assertInstanceOf(InvoiceImporter::class, $container->get(InvoiceImporter::class));
        self::assertInstanceOf(CustomerInvoiceImporter::class, $container->get(CustomerInvoiceImporter::class));
        self::assertInstanceOf(InvoiceSyncJob::class, $container->get(InvoiceSyncJob::class));
        self::assertInstanceOf(OrderMetaBoxSection::class, $container->get(OrderMetaBoxSection::class));
    }
}
