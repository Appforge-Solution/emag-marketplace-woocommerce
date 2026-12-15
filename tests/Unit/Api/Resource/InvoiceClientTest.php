<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\CustomerInvoiceClient;
use AppForge\EmagWooCommerce\Api\Resource\InvoiceCategoriesClient;
use AppForge\EmagWooCommerce\Api\Resource\InvoiceClient;

final class InvoiceClientTest extends ResourceClientTestCase
{
    public function test_invoice_read(): void
    {
        $this->queueFixture('invoice-read.json');
        $client = new InvoiceClient($this->factory);
        $rows = $client->read($this->account, ['category' => 'FC'], 1, 50);
        self::assertCount(1, $rows);
        self::assertSame('FC-700001', $rows[0]['number']);
        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/invoice/read', $recorded[0]->url);
    }

    public function test_customer_invoice_read(): void
    {
        $this->queueFixture('invoice-read.json');
        $client = new CustomerInvoiceClient($this->factory);
        $rows = $client->read($this->account, ['order_id' => 1001]);
        self::assertCount(1, $rows);
        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/customer-invoice/read', $recorded[0]->url);
    }

    public function test_invoice_categories_read(): void
    {
        $this->queueFixture('invoice-categories-read.json');
        $client = new InvoiceCategoriesClient($this->factory);
        $rows = $client->read($this->account);
        self::assertCount(2, $rows);
        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/invoice/categories', $recorded[0]->url);
    }
}
