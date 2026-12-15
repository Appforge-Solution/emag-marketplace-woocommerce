<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Rma;

use AppForge\EmagWooCommerce\Rma\Rma;
use PHPUnit\Framework\TestCase;

final class RmaTest extends TestCase
{
    public function test_from_api_row_hydrates_products(): void
    {
        $rma = Rma::fromApiRow([
            'emag_id' => 500001,
            'order_id' => 1001,
            'status' => 1,
            'reason' => 'wrong item',
            'products' => [
                ['product_id' => 1, 'part_number_key' => 'ABC', 'quantity' => 2, 'unit_price' => 19.99, 'reason' => 'broken'],
            ],
        ]);

        self::assertSame(500001, $rma->emagId);
        self::assertCount(1, $rma->products);
        self::assertSame('ABC', $rma->products[0]->partNumberKey);
    }
}
