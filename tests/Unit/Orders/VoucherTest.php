<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Orders;

use AppForge\EmagWooCommerce\Orders\Voucher;
use PHPUnit\Framework\TestCase;

final class VoucherTest extends TestCase
{
    public function test_from_api_row_maps_fields(): void
    {
        $voucher = Voucher::fromApiRow([
            'id' => 10,
            'status' => 1,
            'sale_price' => 5.0,
            'sale_price_vat' => 0.95,
            'voucher_name' => 'PROMO',
            'created' => '2026-04-23 12:00:00',
            'modified' => '2026-04-23 12:10:00',
            'offered_by' => 'seller',
            'vat' => 0.19,
        ]);

        self::assertSame(10, $voucher->id);
        self::assertSame('PROMO', $voucher->voucherName);
        self::assertSame('seller', $voucher->offeredBy);
        self::assertSame(5.0, $voucher->salePrice);
        self::assertSame(0.95, $voucher->salePriceVat);
        self::assertSame(0.19, $voucher->vat);
    }

    public function test_from_api_row_tolerates_missing_values(): void
    {
        $voucher = Voucher::fromApiRow([]);

        self::assertNull($voucher->id);
        self::assertSame(0, $voucher->status);
        self::assertSame(0.0, $voucher->salePrice);
        self::assertNull($voucher->vat);
    }
}
