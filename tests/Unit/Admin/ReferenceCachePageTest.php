<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Admin;

use AppForge\EmagWooCommerce\Admin\Capabilities;
use AppForge\EmagWooCommerce\Admin\Menu;
use AppForge\EmagWooCommerce\Admin\ReferenceCachePage;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use wpdb;

final class ReferenceCachePageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();

        Functions\when('__')->returnArg();
        Functions\when('esc_html__')->returnArg();
        Functions\when('esc_attr__')->returnArg();
        Functions\when('esc_html')->returnArg();
        Functions\when('esc_attr')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('current_user_can')->alias(static fn(): bool => true);
        Functions\when('admin_url')->alias(static fn(string $p = ''): string => 'https://example.test/wp-admin/' . $p);
        Functions\when('add_query_arg')->alias(
            static fn(array $args, string $base): string => $base . '?' . http_build_query($args)
        );
        Functions\when('wp_nonce_field')->alias(
            static function (string $action): void {
                echo '<input type="hidden" name="_wpnonce" value="NONCE:' . $action . '" />';
            }
        );
        Functions\when('wp_create_nonce')->alias(static fn(string $a): string => 'NONCE:' . $a);
        Functions\when('wp_nonce_url')->alias(static fn(string $url, string $a): string => $url . '&_wpnonce=NONCE:' . $a);
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        $_POST = [];
        $_GET  = [];
        parent::tearDown();
    }

    public function test_register_adds_submenu(): void
    {
        $captured = [];
        Functions\when('add_submenu_page')->alias(
            static function (...$args) use (&$captured): string {
                $captured = $args;
                return '';
            }
        );

        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $page = new ReferenceCachePage($wpdb);
        $page->register();

        self::assertSame(Menu::SLUG, $captured[0]);
        self::assertSame(Capabilities::CAP, $captured[3]);
        self::assertSame(ReferenceCachePage::SLUG, $captured[4]);
    }

    public function test_render_outputs_rows_from_wpdb(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->method('get_results')->willReturn([
            [
                'id' => 1,
                'account_id' => 42,
                'account_name' => 'Main RO',
                'type' => 'vat',
                'cache_key' => 'all',
                'fetched_at' => '2026-04-23 12:00:00',
                'expires_at' => '2026-04-24 12:00:00',
            ],
            [
                'id' => 2,
                'account_id' => 42,
                'account_name' => 'Main RO',
                'type' => 'categories',
                'cache_key' => 'tree-page-1-lang-default',
                'fetched_at' => '2026-04-23 11:00:00',
                'expires_at' => '2026-04-24 11:00:00',
            ],
        ]);

        $page = new ReferenceCachePage($wpdb);

        ob_start();
        $page->render();
        $output = (string) ob_get_clean();

        self::assertStringContainsString('Main RO', $output);
        self::assertStringContainsString('vat', $output);
        self::assertStringContainsString('categories', $output);
        self::assertStringContainsString('tree-page-1-lang-default', $output);
        self::assertStringContainsString('2026-04-23 12:00:00', $output);
    }

    public function test_render_outputs_empty_state_when_no_rows(): void
    {
        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $wpdb->method('get_results')->willReturn([]);

        $page = new ReferenceCachePage($wpdb);

        ob_start();
        $page->render();
        $output = (string) ob_get_clean();

        self::assertStringContainsString('No cached', $output);
    }

    public function test_handle_refresh_schedules_action_scheduler_with_correct_args(): void
    {
        $_POST = ['account_id' => '42'];

        Functions\when('check_admin_referer')->alias(static fn(): int => 1);
        Functions\when('wp_safe_redirect')->alias(
            static fn(string $url): bool => throw new \RuntimeException('redirected:' . $url)
        );

        $captured = null;
        Functions\when('as_enqueue_async_action')->alias(
            static function (string $hook, array $args, string $group) use (&$captured): int {
                $captured = ['hook' => $hook, 'args' => $args, 'group' => $group];
                return 100;
            }
        );

        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $page = new ReferenceCachePage($wpdb);

        try {
            $page->handleRefresh();
        } catch (\RuntimeException $e) {
            // expected
        }

        self::assertIsArray($captured);
        self::assertSame('emag/sync/reference_cache', $captured['hook']);
        self::assertSame([42], $captured['args']);
        self::assertSame('emag-reference-cache', $captured['group']);
    }

    public function test_handle_refresh_blocks_without_capability(): void
    {
        $_POST = ['account_id' => '42'];
        Functions\when('current_user_can')->alias(static fn(): bool => false);
        Functions\when('check_admin_referer')->alias(static fn(): int => 1);
        $died = false;
        Functions\when('wp_die')->alias(static function () use (&$died): void {
            $died = true;
            throw new \RuntimeException('died');
        });

        $wpdb = $this->createMock(wpdb::class);
        $wpdb->prefix = 'wp_';
        $page = new ReferenceCachePage($wpdb);

        try {
            $page->handleRefresh();
        } catch (\RuntimeException) {
            // expected
        }

        self::assertTrue($died);
    }
}
