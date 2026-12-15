<?php

declare(strict_types=1);

namespace AppForge\EmagWooCommerce\Tests\Unit\Api\Resource;

use AppForge\EmagWooCommerce\Api\Resource\AwbPackageClient;

final class AwbPackageClientTest extends ResourceClientTestCase
{
    public function test_save_hits_awb_package_save(): void
    {
        $this->queueFixture('awb-package-save.json');
        $client = new AwbPackageClient($this->factory);

        $result = $client->save($this->account, [['label' => 'M', 'weight' => 1.5, 'length' => 1, 'height' => 2, 'width' => 3, 'is_default' => true]]);

        self::assertSame('M', $result[0]['label']);
        $recorded = $this->http->recordedRequests();
        self::assertStringContainsString('/awb/package/save', $recorded[0]->url);
    }

    public function test_read_returns_row(): void
    {
        $this->queueFixture('awb-package-save.json');
        $client = new AwbPackageClient($this->factory);

        $row = $client->read($this->account);

        self::assertNotNull($row);
        self::assertSame('M', $row[0]['label']);
    }
}
