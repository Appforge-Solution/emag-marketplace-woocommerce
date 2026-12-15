<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders\Admin;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Accounts\AccountRepository;
use AppForge\EmagWooCommerce\Api\Resource\OrderClient;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Orders\Admin\MetaBox;
use AppForge\EmagWooCommerce\Orders\OrderAcknowledger;
use AppForge\EmagWooCommerce\Orders\OrderMap;
use AppForge\EmagWooCommerce\Orders\OrderMapRepository;
use AppForge\EmagWooCommerce\Support\NullLogger;
use AppForge\EmagWooCommerce\Tests\Unit\Orders\WcOrderStub;
use Brain\Monkey;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class MetaBoxTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('current_user_can')->justReturn(true);
        Functions\when('__')->alias(static fn(string $s): string => $s);
        Functions\when('_x')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html__')->alias(static fn(string $s): string => $s);
        Functions\when('esc_html')->alias(static fn(string $s): string => $s);
        Functions\when('esc_attr')->alias(static fn(string $s): string => $s);
        Functions\when('esc_url')->alias(static fn(string $s): string => $s);
        Functions\when('admin_url')->alias(static fn(string $p = ''): string => 'https://site.test/wp-admin/' . $p);
        Functions\when('wp_nonce_field')->justReturn('');
        Functions\when('wp_json_encode')->alias(static fn(mixed $v): string|false => json_encode($v));
        Functions\when('do_action')->alias(static function (string $hook, mixed ...$args): void {});
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    private function account(): Account
    {
        return new Account(
            id: 42,
            name: 'Primary',
            platform: Platform::RO,
            username: 'u',
            password: 'p',
            isActive: true,
            defaultVatId: 1,
            defaultHandlingTime: 1,
            sourceLanguage: null,
            timezone: 'UTC',
            createdAt: null,
            updatedAt: null,
        );
    }

    private function metaBox(Account $account): MetaBox
    {
        $accounts = new class ($account) extends AccountRepository {
            public function __construct(public Account $a)
            {
            }
            public function find(int $id): ?Account
            {
                return 42 === $id ? $this->a : null;
            }
        };

        $maps = new class extends OrderMapRepository {
            public function __construct()
            {
            }
            public function findByWcOrderId(int $wc_order_id): ?OrderMap
            {
                return new OrderMap(1, 42, 1001, $wc_order_id, 1, null, null);
            }
        };

        $client = new class extends OrderClient {
            public function __construct()
            {
            }
        };

        $acknowledger = new OrderAcknowledger($client, new NullLogger());

        return new MetaBox($accounts, $maps, $acknowledger);
    }

    public function test_render_shows_not_an_emag_order_notice_when_meta_missing(): void
    {
        $order = new WcOrderStub(42);
        ob_start();
        $this->metaBox($this->account())->render($order);
        $out = (string) ob_get_clean();

        self::assertStringContainsString('Not an eMAG order', $out);
    }

    public function test_render_fires_extension_hook(): void
    {
        $order = new WcOrderStub(42);
        $order->meta['_emag_account_id'] = '42';
        $order->meta['_emag_order_id'] = '1001';
        $order->meta['_emag_status_code'] = '1';
        $order->meta['_emag_order_type'] = '3';

        $captured = [];
        Functions\when('do_action')->alias(static function (string $hook, mixed ...$args) use (&$captured): void {
            if ('emag/orders/render_metabox_section' === $hook) {
                $captured[] = $args;
            }
        });

        ob_start();
        $this->metaBox($this->account())->render($order);
        ob_get_clean();

        self::assertCount(1, $captured, 'render() must fire the emag/orders/render_metabox_section hook exactly once');
        self::assertSame($order, $captured[0][0]);
    }

    public function test_render_prints_emag_fields_for_tagged_orders(): void
    {
        $order = new WcOrderStub(42);
        $order->meta['_emag_account_id'] = '42';
        $order->meta['_emag_order_id'] = '1001';
        $order->meta['_emag_status_code'] = '1';
        $order->meta['_emag_order_type'] = '3';
        $order->meta['_emag_payment_mode_detailed'] = 'cash';
        $order->meta['_emag_cancellation_reason'] = '';
        $order->meta['_emag_vouchers'] = [['voucher_name' => 'PROMO', 'sale_price' => 5.0]];
        $order->meta['_emag_courier_accounts_properties'] = [['courier' => 'Sameday']];
        $order->meta['_emag_raw_payload_hash'] = 'abc';

        ob_start();
        $this->metaBox($this->account())->render($order);
        $out = (string) ob_get_clean();

        self::assertStringContainsString('1001', $out);
        self::assertStringContainsString('Primary', $out);
        self::assertStringContainsString('PROMO', $out);
        self::assertStringContainsString('Sameday', $out);
        self::assertStringContainsString('Manual acknowledge', $out);
        self::assertStringContainsString('Manage cancellations in Marketplace', $out);
    }
}
