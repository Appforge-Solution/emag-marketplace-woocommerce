<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Rma;

use AppForge\EmagWooCommerce\Rma\Rma;
use AppForge\EmagWooCommerce\Rma\RmaProduct;
use AppForge\EmagWooCommerce\Rma\RmaStatus;
use AppForge\EmagWooCommerce\Rma\WcRefundLinker;
use AppForge\EmagWooCommerce\Support\NullLogger;
use AppForge\EmagWooCommerce\Tests\Unit\Orders\WcOrderStub;
use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

final class WcRefundLinkerTest extends TestCase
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

    public function test_create_refund_returns_wc_refund_id(): void
    {
        $captured = [];
        Functions\when('wc_create_refund')->alias(static function (array $args) use (&$captured): object {
            $captured[] = $args;
            return new class {
                public function update_meta_data(string $key, string $value): void {}
                public function save(): void {}
                public function get_id(): int
                {
                    return 777;
                }
            };
        });

        $order = new WcOrderStub(12);
        $rma = new Rma(555, 1001, RmaStatus::Finalised->value, 'broken', [], 3);
        $products = [
            new RmaProduct(1, 'SKU-A', 2, 25.0, 'broken'),
        ];

        $linker = new WcRefundLinker(new NullLogger());
        $id = $linker->createRefund($order, $rma, $products);

        self::assertSame(777, $id);
        self::assertCount(1, $captured);
        self::assertSame(12, $captured[0]['order_id']);
        self::assertStringContainsString('eMAG RMA #555', (string) $captured[0]['reason']);
        self::assertFalse($captured[0]['refund_payment']);
    }

    public function test_throws_when_wp_error(): void
    {
        Functions\when('wc_create_refund')->alias(static fn(array $args): \WP_Error => new \WP_Error('x', 'nope'));

        $order = new WcOrderStub(12);
        $rma = new Rma(10, 20, RmaStatus::Finalised->value, '', [], 3);
        $linker = new WcRefundLinker(new NullLogger());

        $this->expectException(\RuntimeException::class);
        $linker->createRefund($order, $rma, [new RmaProduct(1, '', 1, 10.0, '')]);
    }
}
