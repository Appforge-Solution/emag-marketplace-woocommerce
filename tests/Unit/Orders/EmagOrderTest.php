<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Enums\EmagOrderStatus;
use AppForge\EmagWooCommerce\Orders\EmagOrder;
use PHPUnit\Framework\TestCase;

final class EmagOrderTest extends TestCase
{
    public function test_from_api_row_aggregates_products_and_customer(): void
    {
        $order = EmagOrder::fromApiRow([
            'id' => 1001,
            'status' => 2,
            'payment_mode_id' => 1,
            'payment_mode' => 'COD',
            'detailed_payment_method' => 'cash',
            'currency' => 'RON',
            'date' => '2026-04-23 12:00:00',
            'shipping_tax' => 15.0,
            'shipping_tax_voucher_split' => [['id' => 1]],
            'cancellation_reason' => null,
            'customer' => ['id' => 5, 'email' => 'a@b.test'],
            'products' => [
                ['id' => 1, 'product_id' => 'DABC', 'sale_price' => 10, 'quantity' => 1, 'part_number' => 'SKU-1'],
                ['id' => 2, 'product_id' => 'DDEF', 'sale_price' => 20, 'quantity' => 2, 'part_number' => 'SKU-2'],
            ],
            'vouchers' => [
                ['id' => 99, 'voucher_name' => 'PROMO', 'sale_price' => 5, 'sale_price_vat' => 1],
            ],
            'attachments' => [['id' => 1]],
            'courier_accounts' => [['courier_account_id' => 3]],
        ]);

        self::assertSame(1001, $order->id);
        self::assertSame(EmagOrderStatus::InProgress, $order->status);
        self::assertSame('RON', $order->currency);
        self::assertSame(15.0, $order->shippingTax);
        self::assertCount(2, $order->products);
        self::assertCount(1, $order->vouchers);
        self::assertCount(1, $order->courierAccountsProperties);
        self::assertNotNull($order->customer);
        self::assertSame('a@b.test', $order->customer->email);
    }

    public function test_unknown_status_falls_back_to_new(): void
    {
        $order = EmagOrder::fromApiRow(['id' => 1002, 'status' => 99]);

        self::assertSame(EmagOrderStatus::New, $order->status);
    }

    public function test_raw_is_preserved_for_hashing(): void
    {
        $row   = ['id' => 1, 'status' => 1];
        $order = EmagOrder::fromApiRow($row);

        self::assertSame($row, $order->raw);
    }
}
