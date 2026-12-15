<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Orders\StatusRegistrar;
use Brain\Monkey;
use Brain\Monkey\Actions;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class StatusRegistrarTest extends TestCase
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

    public function test_register_hooks_init_and_wc_order_statuses_filter(): void
    {
        Actions\expectAdded('init')->once();
        Filters\expectAdded('wc_order_statuses')->once();

        (new StatusRegistrar())->register();
        self::assertTrue(true);
    }

    public function test_register_post_statuses_calls_register_for_each_slug(): void
    {
        $calls = [];
        Functions\when('register_post_status')->alias(static function (string $slug, array $args = []) use (&$calls): void {
            $calls[] = $slug;
        });
        Functions\when('_x')->alias(static fn(string $s): string => $s);
        Functions\when('_n_noop')->alias(static fn(string $s, string $p): array => ['0' => $s, '1' => $p]);

        (new StatusRegistrar())->registerPostStatuses();

        self::assertSame(
            [
                'wc-emag-new',
                'wc-emag-ack',
                'wc-emag-prepared',
                'wc-emag-returned',
            ],
            $calls
        );
    }

    public function test_filter_status_dropdown_inserts_custom_labels(): void
    {
        Functions\when('_x')->alias(static fn(string $s): string => $s);

        $out = (new StatusRegistrar())->filterStatusDropdown(['wc-processing' => 'Processing']);

        self::assertArrayHasKey('wc-emag-new', $out);
        self::assertArrayHasKey('wc-emag-ack', $out);
        self::assertArrayHasKey('wc-emag-prepared', $out);
        self::assertArrayHasKey('wc-emag-returned', $out);
        self::assertSame('Processing', $out['wc-processing']);
    }

    public function test_filter_status_dropdown_tolerates_non_array_input(): void
    {
        Functions\when('_x')->alias(static fn(string $s): string => $s);

        $out = (new StatusRegistrar())->filterStatusDropdown(null);

        self::assertArrayHasKey('wc-emag-new', $out);
    }
}
