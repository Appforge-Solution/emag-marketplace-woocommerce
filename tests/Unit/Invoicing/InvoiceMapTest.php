<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Invoicing;

use AppForge\EmagWooCommerce\Invoicing\Invoice;
use AppForge\EmagWooCommerce\Invoicing\InvoiceMap;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class InvoiceMapTest extends TestCase
{
    public function test_from_row_hydrates(): void
    {
        $map = InvoiceMap::fromRow([
            'id' => 1,
            'account_id' => 42,
            'emag_invoice_id' => 700001,
            'wc_order_id' => 1234,
            'type' => InvoiceMap::TYPE_INVOICE,
            'emitted_at' => '2026-04-23 10:00:00',
            'pdf_cached_at' => null,
            'created_at' => '2026-04-23 11:00:00',
        ]);

        self::assertSame('700001', $map->emagInvoiceId);
        self::assertSame(InvoiceMap::TYPE_INVOICE, $map->type);
        self::assertInstanceOf(DateTimeImmutable::class, $map->emittedAt);
        self::assertNull($map->pdfCachedAt);
    }

    public function test_invoice_dto_from_api_row(): void
    {
        $inv = Invoice::fromApiRow([
            'emag_id' => 700001,
            'order_id' => 1001,
            'category' => 'EMG',
            'number' => '12345',
            'emitted_at' => '2026-04-23 10:00:00',
            'total_with_vat' => 99.99,
            'currency' => 'RON',
        ]);
        self::assertSame(99.99, $inv->total);
        self::assertSame('EMG', $inv->category);
        self::assertSame('RON', $inv->currency);
    }
}
