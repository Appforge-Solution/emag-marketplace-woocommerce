<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\AwbClient;
use AppForge\EmagWooCommerce\Exceptions\ApiException;
use AppForge\EmagWooCommerce\Http\HttpResponse;

final class AwbClientTest extends ResourceClientTestCase
{
    public function test_save_posts_payload_and_returns_first_row(): void
    {
        $this->queueFixture('awb-save.json');
        $client = new AwbClient($this->factory);

        $result = $client->save($this->account, ['order_id' => 1001, 'courier_account_id' => 1]);

        self::assertSame(900001, $result['emag_id']);
        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/awb/save', $recorded[0]->url);
    }

    public function test_read_returns_row_or_null(): void
    {
        $this->queueFixture('awb-read.json');
        $client = new AwbClient($this->factory);

        $row = $client->read($this->account, 900001);

        self::assertNotNull($row);
        self::assertSame(900001, $row['emag_id']);
    }

    public function test_read_pdf_returns_binary(): void
    {
        $this->http->queueResponse(new HttpResponse(200, [], '%PDF-1.4 binary content'));
        $client = new AwbClient($this->factory);

        $bytes = $client->readPdf($this->account, 900001);

        self::assertSame('%PDF-1.4 binary content', $bytes);
        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/awb/read_pdf?emag_id=900001', $recorded[0]->url);
        self::assertSame('GET', $recorded[0]->method);
    }

    public function test_read_zpl_returns_binary(): void
    {
        $this->http->queueResponse(new HttpResponse(200, [], base64_encode('^XA^FX^XZ')));
        $client = new AwbClient($this->factory);

        $bytes = $client->readZpl($this->account, 900001);

        self::assertSame('^XA^FX^XZ', $bytes);
        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/awb/read_zpl?emag_id=900001', $recorded[0]->url);
    }

    public function test_read_pdf_raises_on_http_error(): void
    {
        $this->http->queueResponse(new HttpResponse(500, [], 'boom'));
        $client = new AwbClient($this->factory);

        $this->expectException(ApiException::class);
        $client->readPdf($this->account, 900001);
    }
}
