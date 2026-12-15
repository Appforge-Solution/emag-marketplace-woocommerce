<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Admin;

use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Admin\Menu;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class MenuTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_slug_constant_matches_contract(): void
    {
        self::assertSame('emag-marketplace', Menu::SLUG);
    }

    public function test_register_calls_add_menu_page_with_expected_arguments(): void
    {
        $captured = [];

        Functions\when('__')->returnArg();
        Functions\when('add_menu_page')->alias(
            static function (...$args) use (&$captured): string {
                $captured = $args;
                return 'emag-marketplace';
            }
        );

        $menu = new Menu();
        $menu->register();

        self::assertSame('eMAG Marketplace', $captured[0]);
        self::assertSame('eMAG Marketplace', $captured[1]);
        self::assertSame(Capabilities::CAP, $captured[2]);
        self::assertSame(Menu::SLUG, $captured[3]);
        self::assertIsArray($captured[4]);
        self::assertSame($menu, $captured[4][0]);
        self::assertSame('renderDashboard', $captured[4][1]);
        self::assertSame('dashicons-store', $captured[5]);
        self::assertSame(56, $captured[6]);
    }

    public function test_render_dashboard_outputs_wrap_when_user_has_cap(): void
    {
        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('current_user_can')->alias(
            static fn(string $cap): bool => Capabilities::CAP === $cap
        );

        $menu = new Menu();

        ob_start();
        $menu->renderDashboard();
        $output = (string) ob_get_clean();

        self::assertStringContainsString('<div class="wrap">', $output);
        self::assertStringContainsString('eMAG Marketplace', $output);
    }

    public function test_render_dashboard_blocks_when_user_lacks_cap(): void
    {
        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('current_user_can')->alias(static fn(): bool => false);

        $died = false;
        Functions\when('wp_die')->alias(static function () use (&$died): void {
            $died = true;
            throw new \RuntimeException('wp_die called');
        });

        $menu = new Menu();

        try {
            $menu->renderDashboard();
            self::fail('Expected wp_die to be triggered.');
        } catch (\RuntimeException $e) {
            self::assertTrue($died);
        }
    }
}
