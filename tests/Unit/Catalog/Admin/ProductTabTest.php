<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Catalog\Admin;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Catalog\Admin\ProductTab;
use AppForge\EmagWooCommerce\Catalog\Listing;
use AppForge\EmagWooCommerce\Catalog\ListingRepository;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Enums\SyncStatus;
use AppForge\EmagWooCommerce\Enums\ValidationStatus;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class ProductTabTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('current_user_can')->justReturn(true);
        Functions\when('wp_nonce_field')->justReturn('');
        Functions\when('woocommerce_wp_text_input')->justReturn(null);
        Functions\when('__')->alias(static fn(string $s) => $s);
        Functions\when('esc_html__')->alias(static fn(string $s) => $s);
        Functions\when('esc_html')->alias(static fn(mixed $s) => (string) $s);
        Functions\when('esc_attr')->alias(static fn(mixed $s) => (string) $s);
        Functions\when('esc_url')->alias(static fn(mixed $s) => (string) $s);
        Functions\when('admin_url')->alias(static fn(string $p = '') => 'https://site.test/' . $p);
        Functions\when('add_query_arg')->alias(static function (array $args, string $base): string {
            return $base . '?' . http_build_query($args);
        });
        Functions\when('wp_nonce_url')->alias(static fn(string $url, string $action): string => $url . '&_nonce=x');
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_add_tab_returns_tab_array(): void
    {
        $tab = new ProductTab(
            $this->createMock(ListingRepository::class),
            $this->createMock(AccountRepository::class),
        );

        $out = $tab->addTab(['existing' => []]);
        self::assertArrayHasKey('emag', $out);
        self::assertArrayHasKey('existing', $out);
        self::assertSame('emag_product_data', $out['emag']['target']);
    }

    public function test_render_panel_includes_each_active_account(): void
    {
        $account = new Account(42, 'Primary', Platform::RO, 'u', 'p', true, 1, 1, null, 'UTC', null, null);
        $listing = new Listing(
            9,
            42,
            100,
            null,
            'DABC',
            null,
            null,
            SyncStatus::Synced,
            ValidationStatus::Approved,
            null,
            new DateTimeImmutable('2026-04-23T10:00:00+00:00'),
            null,
            null,
            null,
        );

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('findByWcProduct')->willReturn($listing);
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('allActive')->willReturn([$account]);

        $GLOBALS['post'] = (object) ['ID' => 100];

        $tab = new ProductTab($listings, $accounts);
        ob_start();
        $tab->renderPanel();
        $out = (string) ob_get_clean();

        self::assertStringContainsString('Primary', $out);
        self::assertStringContainsString('synced', $out);
        self::assertStringContainsString('Approved', $out);
        self::assertStringContainsString('emag_product_data', $out);

        unset($GLOBALS['post']);
    }

    public function test_render_panel_shows_dashes_when_no_listing(): void
    {
        $account = new Account(42, 'Primary', Platform::RO, 'u', 'p', true, 1, 1, null, 'UTC', null, null);

        $listings = $this->createMock(ListingRepository::class);
        $listings->method('findByWcProduct')->willReturn(null);
        $accounts = $this->createMock(AccountRepository::class);
        $accounts->method('allActive')->willReturn([$account]);

        $GLOBALS['post'] = (object) ['ID' => 100];

        $tab = new ProductTab($listings, $accounts);
        ob_start();
        $tab->renderPanel();
        $out = (string) ob_get_clean();

        self::assertStringContainsString('—', $out);

        unset($GLOBALS['post']);
    }
}
