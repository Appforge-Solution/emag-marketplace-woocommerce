<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Campaigns;

use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Accounts\KeyProvider;
use AppForge\EmagWooCommerce\Campaigns\Admin\ProposalBulkAction;
use AppForge\EmagWooCommerce\Campaigns\Admin\SmartDealsColumn;
use AppForge\EmagWooCommerce\Campaigns\CampaignProposalService;
use AppForge\EmagWooCommerce\Campaigns\CampaignsServiceProvider;
use AppForge\EmagWooCommerce\Campaigns\SmartDealsService;
use AppForge\EmagWooCommerce\Plugin;
use AppForge\EmagWooCommerce\Support\Encryption;
use AppForge\EmagWooCommerce\Support\LoggerInterface;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use PHPUnit\Framework\TestCase;

final class CampaignsServiceProviderTest extends TestCase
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
        $container->instance(KeyProvider::class, new KeyProvider(static fn(string $name): ?string => $raw_key));
        $GLOBALS['wpdb'] = new \wpdb();
        $container->instance(
            AccountRepository::class,
            new AccountRepository($GLOBALS['wpdb'], new Encryption($raw_key))
        );

        (new CampaignsServiceProvider())->register($container);

        self::assertInstanceOf(CampaignProposalService::class, $container->get(CampaignProposalService::class));
        self::assertInstanceOf(SmartDealsService::class, $container->get(SmartDealsService::class));
        self::assertInstanceOf(ProposalBulkAction::class, $container->get(ProposalBulkAction::class));
        self::assertInstanceOf(SmartDealsColumn::class, $container->get(SmartDealsColumn::class));
    }
}
