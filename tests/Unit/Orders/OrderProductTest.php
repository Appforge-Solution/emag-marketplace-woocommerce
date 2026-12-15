<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Orders\OrderProduct;
use PHPUnit\Framework\TestCase;

final class OrderProductTest extends TestCase
{
    public function test_from_api_row_parses_line(): void
    {
        $product = OrderProduct::fromApiRow([
            'id' => 50,
            'product_id' => 'DABCDEFGH',
            'mkt_id' => 'MKT-1',
            'name' => 'Widget',
            'status' => 1,
            'part_number' => 'SKU-1',
            'ext_part_number' => 'EXT-1',
            'quantity' => 2,
            'initial_qty' => 3,
            'storno_qty' => 1,
            'reserved_qty' => 0,
            'sale_price' => 99.99,
            'original_price' => 120.0,
            'vat' => 0.19,
            'currency' => 'RON',
            'created' => '2026-04-23 10:00:00',
            'modified' => '2026-04-23 11:00:00',
            'details' => ['offer_type' => 'FBE'],
            'recycle_warranties' => [['type' => 'WEEE']],
        ]);

        self::assertSame(50, $product->id);
        self::assertSame('DABCDEFGH', $product->productId);
        self::assertSame('MKT-1', $product->mktId);
        self::assertSame('SKU-1', $product->partNumber);
        self::assertSame(2, $product->quantity);
        self::assertSame(3, $product->initialQty);
        self::assertSame(99.99, $product->salePrice);
        self::assertSame(0.19, $product->vat);
        self::assertSame('RON', $product->currency);
        self::assertSame(['offer_type' => 'FBE'], $product->details);
        self::assertCount(1, $product->recycleWarranties);
    }

    public function test_initial_qty_defaults_to_quantity(): void
    {
        $product = OrderProduct::fromApiRow([
            'id' => 50,
            'quantity' => 5,
            'sale_price' => 10,
        ]);

        self::assertSame(5, $product->initialQty);
        self::assertSame(5, $product->quantity);
    }
}
