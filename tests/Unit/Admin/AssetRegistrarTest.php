<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Admin;

use AppForge\EmagWooCommerce\Admin\AssetRegistrar;
use Brain\Monkey;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class AssetRegistrarTest extends TestCase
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

    public function test_register_hooks_admin_enqueue_scripts(): void
    {
        $captured = null;
        Functions\when('add_action')->alias(
            static function (string $hook, $cb) use (&$captured): void {
                if ($hook === 'admin_enqueue_scripts') {
                    $captured = $cb;
                }
            }
        );

        $registrar = new AssetRegistrar();
        $registrar->register();

        self::assertIsArray($captured);
        self::assertSame([$registrar, 'enqueueAdminAssets'], $captured);
    }

    public function test_enqueue_fires_hook_for_emag_admin_pages(): void
    {
        $fired = [];
        Functions\when('do_action')->alias(
            static function (string $hook, ...$args) use (&$fired): void {
                $fired[] = [$hook, $args];
            }
        );

        $registrar = new AssetRegistrar();
        $registrar->enqueueAdminAssets('toplevel_page_emag-marketplace');

        self::assertCount(1, $fired);
        self::assertSame(AssetRegistrar::HOOK_REGISTERED, $fired[0][0]);
        self::assertSame('toplevel_page_emag-marketplace', $fired[0][1][0]);
    }

    public function test_enqueue_is_silent_on_other_pages(): void
    {
        $fired = [];
        Functions\when('do_action')->alias(
            static function (string $hook, ...$args) use (&$fired): void {
                $fired[] = $hook;
            }
        );

        $registrar = new AssetRegistrar();
        $registrar->enqueueAdminAssets('index.php');

        self::assertSame([], $fired);
    }

    public function test_handles_match_expected_constants(): void
    {
        self::assertSame('emag-admin', AssetRegistrar::HANDLE_ADMIN_JS);
        self::assertSame('emag-admin', AssetRegistrar::HANDLE_ADMIN_CSS);
        self::assertSame('emag_wc_admin_assets_registered', AssetRegistrar::HOOK_REGISTERED);
    }
}
