<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Accounts\Account;
use AppForge\EmagWooCommerce\Enums\Platform;
use AppForge\EmagWooCommerce\Orders\EmagOrder;
use AppForge\EmagWooCommerce\Orders\OrderFactory;
use AppForge\EmagWooCommerce\Orders\OrderMap;
use AppForge\EmagWooCommerce\Orders\StatusMapper;
use AppForge\EmagWooCommerce\Support\FrozenClock;
use AppForge\EmagWooCommerce\Support\NullLogger;
use Brain\Monkey;
use Brain\Monkey\Functions;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class OrderFactoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('wp_json_encode')->alias(static fn(mixed $v): string|false => json_encode($v));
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
            username: 'api-user',
            password: 's3cret',
            isActive: true,
            defaultVatId: 1,
            defaultHandlingTime: 1,
            sourceLanguage: null,
            timezone: 'UTC',
            createdAt: null,
            updatedAt: null,
        );
    }

    private function factory(): OrderFactory
    {
        return new OrderFactory(
            new StatusMapper(),
            new NullLogger(),
            new FrozenClock(new DateTimeImmutable('2026-04-23T12:00:00+00:00')),
        );
    }

    private function orderPayload(): EmagOrder
    {
        return EmagOrder::fromApiRow([
            'id' => 1001,
            'status' => 1,
            'payment_mode' => 'COD',
            'detailed_payment_method' => 'cash',
            'currency' => 'RON',
            'shipping_tax' => 15.0,
            'customer' => [
                'name' => 'Ana Popescu',
                'email' => 'ana@example.com',
                'phone_1' => '+40700000000',
                'billing_country' => 'RO',
                'billing_locality' => 'Bucuresti',
                'billing_street' => 'Strada 1',
                'billing_postal_code' => '012345',
            ],
            'products' => [
                ['id' => 1, 'product_id' => 'DABC', 'part_number' => 'SKU-1', 'sale_price' => 10.0, 'status' => 1, 'quantity' => 2, 'name' => 'Widget'],
                ['id' => 2, 'product_id' => 'DDEF', 'part_number' => 'SKU-MISSING', 'sale_price' => 5.0, 'status' => 1, 'quantity' => 1, 'name' => 'Unknown'],
            ],
            'vouchers' => [
                ['id' => 99, 'voucher_name' => 'PROMO', 'sale_price' => 3.0, 'sale_price_vat' => 0.5, 'offered_by' => 'seller'],
            ],
            'courier_accounts' => [['courier_account_id' => 3]],
        ]);
    }

    public function test_create_builds_wc_order_with_customer_products_and_meta(): void
    {
        $stub = new WcOrderStub();
        Functions\when('wc_create_order')->alias(static fn() => $stub);
        Functions\when('wc_get_order')->alias(static fn() => $stub);
        Functions\when('wc_get_product_id_by_sku')->alias(static function (string $sku): int {
            return 'SKU-1' === $sku ? 123 : 0;
        });
        Functions\when('wc_get_product')->alias(static function (int $id): \WC_Product {
            return new \WC_Product();
        });

        $factory = $this->factory();
        $order   = $factory->createOrUpdateWcOrder($this->account(), $this->orderPayload(), null);

        self::assertSame($stub, $order);
        self::assertSame('Ana', $stub->billing['first_name']);
        self::assertSame('Popescu', $stub->billing['last_name']);
        self::assertSame('ana@example.com', $stub->billing['email']);
        self::assertSame('RO', $stub->billing['country']);
        self::assertCount(1, $stub->addedProducts);
        self::assertSame(2, $stub->addedProducts[0]['qty']);
        self::assertSame(20.0, $stub->addedProducts[0]['args']['total']);
        $names = array_column($stub->genericLines, 'name');
        self::assertContains('Unknown', $names);
        self::assertContains('eMAG shipping', $names);
        self::assertSame('emag-new', $stub->status);
        self::assertSame('42', $stub->meta['_emag_account_id']);
        self::assertSame('1001', $stub->meta['_emag_order_id']);
        self::assertSame('1', $stub->meta['_emag_status_code']);
        self::assertSame('cash', $stub->meta['_emag_payment_mode_detailed']);
        self::assertNotEmpty($stub->meta['_emag_raw_payload_hash']);
        self::assertSame(1, $stub->saveCalls);
        // Shipping line added via add_item (present because shipping_tax > 0); fallback product also via add_item.
        self::assertGreaterThanOrEqual(1, count($stub->genericLines));
    }

    public function test_update_short_circuits_when_payload_hash_matches(): void
    {
        $stub = new WcOrderStub(5001);
        $stub->meta['_emag_raw_payload_hash'] = hash('sha256', json_encode($this->sortedRaw()));

        Functions\when('wc_get_order')->alias(static fn() => $stub);
        Functions\when('wc_create_order')->alias(static fn() => $stub);
        Functions\when('wc_get_product_id_by_sku')->alias(static fn(): int => 0);
        Functions\when('wc_get_product')->alias(static fn(int $id) => null);

        $map   = new OrderMap(1, 42, 1001, 5001, 1, null, null);
        $order = $this->factory()->createOrUpdateWcOrder($this->account(), $this->orderPayload(), $map);

        self::assertSame(0, $stub->saveCalls);
        self::assertSame([], $stub->addedProducts);
        self::assertSame($stub, $order);
    }

    public function test_update_rebuilds_line_items_when_hash_differs(): void
    {
        $stub = new WcOrderStub(5001);
        $stub->meta['_emag_raw_payload_hash'] = 'stale-hash';

        Functions\when('wc_get_order')->alias(static fn() => $stub);
        Functions\when('wc_create_order')->alias(static fn() => $stub);
        Functions\when('wc_get_product_id_by_sku')->alias(static fn(string $sku): int => 'SKU-1' === $sku ? 123 : 0);
        Functions\when('wc_get_product')->alias(static function (int $id): \WC_Product {
            return new \WC_Product();
        });

        $map   = new OrderMap(1, 42, 1001, 5001, 1, null, null);
        $this->factory()->createOrUpdateWcOrder($this->account(), $this->orderPayload(), $map);

        self::assertSame(1, $stub->saveCalls);
        self::assertNotSame('stale-hash', $stub->meta['_emag_raw_payload_hash']);
    }

    /**
     * @return array<string, mixed>
     */
    private function sortedRaw(): array
    {
        $raw = $this->orderPayload()->raw;
        ksort($raw);
        return $raw;
    }
}
